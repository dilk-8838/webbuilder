<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\SiteTemplates;
use App\Services\ThemePresets;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $presets = ThemePresets::all();
        $presetMap = collect($presets)->keyBy('id')->all();

        return view('home', [
            'templates' => SiteTemplates::catalog(),
            'presets' => $presets,
            'presetMap' => $presetMap,
        ]);
    }
}
