<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

class PageController extends Controller
{
    public function sitemap(): Response
    {
        $paths = [
            '/',
            '/features',
            '/how-it-works',
            '/docs',
            '/security',
            '/privacy',
            '/terms',
            '/changelog',
            '/contact',
        ];

        $today = now()->toDateString();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($paths as $path) {
            $loc = htmlspecialchars(url($path), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $priority = $path === '/' ? '1.0' : '0.7';
            $xml .= "  <url>\n    <loc>{$loc}</loc>\n    <lastmod>{$today}</lastmod>\n    <priority>{$priority}</priority>\n  </url>\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function features(): View
    {
        return view('pages.features');
    }

    public function howItWorks(): View
    {
        return view('pages.how-it-works');
    }

    public function docs(): View
    {
        return view('pages.docs');
    }

    public function security(): View
    {
        return view('pages.security');
    }

    public function privacy(): View
    {
        return view('pages.privacy');
    }

    public function terms(): View
    {
        return view('pages.terms');
    }

    public function changelog(): View
    {
        return view('pages.changelog');
    }

    public function contact(): View
    {
        return view('pages.contact');
    }
}
