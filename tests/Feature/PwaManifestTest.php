<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaManifestTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_is_valid_webmanifest(): void
    {
        $response = $this->get(route('pwa.manifest'));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/manifest+json; charset=UTF-8');

        $manifest = $response->json();

        $this->assertSame('/', $manifest['id']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertNotEmpty($manifest['name']);
        $this->assertNotEmpty($manifest['icons']);
        $this->assertTrue(
            collect($manifest['icons'])->contains(fn (array $icon) => str_contains($icon['src'], 'icon-192.png'))
        );
    }

    public function test_offline_page_is_available(): void
    {
        $this->get(route('pwa.offline'))
            ->assertOk()
            ->assertSee('অফলাইন', false);
    }

    public function test_home_links_manifest_and_pwa_assets(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('/js/pwa.js', false)
            ->assertSee('apple-touch-icon', false);
    }

    public function test_service_worker_file_is_public(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $this->assertStringContainsString('smtii-pwa', (string) file_get_contents(public_path('sw.js')));

        $this->get(route('pwa.sw'))
            ->assertOk()
            ->assertHeader('Service-Worker-Allowed', '/');
    }
}
