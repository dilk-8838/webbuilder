<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
}
