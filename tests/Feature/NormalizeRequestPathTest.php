<?php

namespace Tests\Feature;

use App\Http\Middleware\NormalizeRequestPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class NormalizeRequestPathTest extends TestCase
{
    use RefreshDatabase;

    public function test_middleware_redirects_double_slash_paths(): void
    {
        $request = Request::create('https://suchana.bd/admin/login', 'GET');
        $request->server->set('REQUEST_URI', '//admin/login');

        $response = (new NormalizeRequestPath)->handle(
            $request,
            fn () => response('should-not-run')
        );

        $this->assertTrue($response->isRedirection());
        $this->assertSame('/admin/login', parse_url($response->headers->get('Location'), PHP_URL_PATH));
    }

    public function test_single_slash_admin_login_works(): void
    {
        $this->get('/admin/login')->assertOk();
    }
}
