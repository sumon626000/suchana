<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $urls = [
            ['loc' => route('home'), 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => route('courses.index'), 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => route('branches.index'), 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => route('notices.index'), 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => route('about'), 'changefreq' => 'monthly', 'priority' => '0.6'],
            ['loc' => route('contact'), 'changefreq' => 'monthly', 'priority' => '0.6'],
            ['loc' => route('faq'), 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => route('privacy'), 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['loc' => route('terms'), 'changefreq' => 'yearly', 'priority' => '0.3'],
            ['loc' => route('verify'), 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => route('track'), 'changefreq' => 'monthly', 'priority' => '0.5'],
        ];

        foreach (Course::query()->where('is_active', true)->orderBy('id')->get(['id', 'updated_at']) as $course) {
            $urls[] = [
                'loc' => route('courses.show', $course),
                'lastmod' => optional($course->updated_at)?->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.7',
            ];
        }

        $xml = view('seo.sitemap', ['urls' => $urls])->render();

        return response($xml, 200)->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
