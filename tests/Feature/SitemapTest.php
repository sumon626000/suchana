<?php

namespace Tests\Feature;

use App\Models\Course;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_xml_is_available(): void
    {
        Course::query()->create([
            'name_bn' => 'টেস্ট',
            'name_en' => 'Test',
            'level' => 'Level 2',
            'duration_bn' => '১ মাস',
            'duration_en' => '1 month',
            'seats_total' => 10,
            'seats_available' => 10,
            'fee' => 0,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('home'), false)
            ->assertSee(route('courses.index'), false);
    }
}
