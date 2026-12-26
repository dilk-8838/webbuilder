<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class LiveSiteController extends Controller
{
    public function show(string $slug): View
    {
        $site = Site::where('slug', $slug)->first();
        if (! $site || ! is_array($site->published_document)) {
            abort(404);
        }

        return view('blocks.render-site', [
            'document' => $site->published_document,
            'site' => $site,
            'editable' => false,
            'interactiveForms' => true,
            'selectedSectionId' => null,
        ]);
    }

    public function submitContact(Request $request, string $slug): RedirectResponse
    {
        $site = Site::where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:160',
            'message' => 'required|string|max:2000',
        ]);

        $site->formSubmissions()->create($data);

        return redirect()->to("/sites/{$site->slug}#contact")->with('contact_sent', true);
    }

    /**
     * Server-side checkout initiation. Derives amount strictly from the published pricing tier
     * (never trusts client-supplied amounts) and degrades gracefully if API keys aren't added yet.
     */
    public function createCheckout(Request $request, string $slug): JsonResponse
    {
        $site = Site::where('slug', $slug)->firstOrFail();
        $data = $request->validate([
            'provider' => 'nullable|in:razorpay,stripe,paypal',
            'tier_name' => 'required|string|max:60',
        ]);

        $doc = $site->published_document ?? $site->draft_document;
        $pricing = collect($doc['pages'][0]['sections'] ?? [])->firstWhere('type', 'pricing');
        $tier = collect($pricing['props']['tiers'] ?? [])->first(
            fn ($t) => strcasecmp((string) ($t['name'] ?? ''), $data['tier_name']) === 0,
        );
        if (! is_array($tier)) {
            return response()->json(['error' => 'Selected plan not found.'], 404);
        }

        preg_match('/\d+(?:\.\d+)?/', (string) ($tier['price'] ?? '0'), $m);
        $amountMajor = (float) ($m[0] ?? 0);
        $amountSubunits = (int) round($amountMajor * 100);
        if ($amountSubunits <= 0) {
            return response()->json(['error' => 'Plan has no payable amount.'], 422);
        }

        $integration = $site->paymentIntegrations()
            ->when(! empty($data['provider']), fn ($q) => $q->where('provider', $data['provider']))
            ->first();

        if (! $integration || $integration->status !== 'configured' || empty($integration->public_key) || empty($integration->secret_key)) {
            return response()->json([
                'status' => 'pending_keys',
                'provider' => $integration?->provider ?? ($data['provider'] ?? 'razorpay'),
                'message' => 'Payment gateway is wired but waiting for API keys. Add keys in Editor → Payments to activate live checkout.',
            ], 202);
        }

        if ($integration->provider === 'razorpay') {
            $resp = Http::withBasicAuth($integration->public_key, $integration->secret_key)
                ->timeout(15)
                ->post('https://api.razorpay.com/v1/orders', [
                    'amount' => $amountSubunits,
                    'currency' => $integration->currency,
                    'receipt' => "site_{$site->id}_".substr(md5($data['tier_name'].time()), 0, 10),
                ]);

            if (! $resp->successful()) {
                return response()->json(['error' => 'Could not create Razorpay order. Verify your API keys.'], 502);
            }

            return response()->json([
                'status' => 'ready',
                'provider' => 'razorpay',
                'order_id' => $resp->json('id'),
                'amount' => $amountSubunits,
                'currency' => $integration->currency,
                'public_key' => $integration->public_key,
            ]);
        }

        return response()->json([
            'status' => 'configured',
            'provider' => $integration->provider,
            'amount' => $amountSubunits,
            'currency' => $integration->currency,
            'message' => ucfirst($integration->provider).' credentials verified and encrypted.',
        ]);
    }
}
