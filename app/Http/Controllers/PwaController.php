<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PwaController extends Controller
{
    public function manifest(): Response
    {
        $nameBn = (string) Settings::get('site_name_bn', 'সুচনা SMTTI');
        $nameEn = (string) Settings::get('site_name', 'Suchana SMTTI');
        $short = mb_substr($nameBn !== '' ? $nameBn : $nameEn, 0, 12);
        $description = (string) Settings::get(
            'meta_description_bn',
            'সুচনা মেডিকেল এন্ড টেকনিক্যাল ট্রেনিং ইনস্টিটিউট — বিনামূল্যে দক্ষতা প্রশিক্ষণ ও NSDA সনদ।'
        );

        $theme = match ((string) Settings::get('theme_color', 'green')) {
            'sky' => '#1f6fd6',
            'red' => '#c8202f',
            'purple' => '#6a1f8f',
            default => '#0a7a4b',
        };

        $manifest = [
            'id' => '/',
            'name' => $nameBn !== '' ? $nameBn : $nameEn,
            'short_name' => $short,
            'description' => $description,
            'start_url' => '/?utm_source=pwa',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait-primary',
            'background_color' => '#f6f8fb',
            'theme_color' => $theme,
            'lang' => 'bn',
            'dir' => 'ltr',
            'categories' => ['education', 'productivity'],
            'icons' => [
                [
                    'src' => asset('images/pwa/icon-192.png'),
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('images/pwa/icon-512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('images/pwa/maskable-192.png'),
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
                [
                    'src' => asset('images/pwa/maskable-512.png'),
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
            'shortcuts' => [
                [
                    'name' => 'কোর্সসমূহ',
                    'short_name' => 'কোর্স',
                    'url' => '/courses?utm_source=pwa_shortcut',
                    'icons' => [['src' => asset('images/pwa/icon-192.png'), 'sizes' => '192x192']],
                ],
                [
                    'name' => 'আবেদন করুন',
                    'short_name' => 'আবেদন',
                    'url' => '/apply?utm_source=pwa_shortcut',
                    'icons' => [['src' => asset('images/pwa/icon-192.png'), 'sizes' => '192x192']],
                ],
                [
                    'name' => 'আবেদন ট্র্যাক',
                    'short_name' => 'ট্র্যাক',
                    'url' => '/track?utm_source=pwa_shortcut',
                    'icons' => [['src' => asset('images/pwa/icon-192.png'), 'sizes' => '192x192']],
                ],
            ],
        ];

        return response(json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), 200)
            ->header('Content-Type', 'application/manifest+json; charset=UTF-8')
            ->header('Cache-Control', 'public, max-age=3600');
    }

    public function offline(): View
    {
        return view('public.offline');
    }
}
