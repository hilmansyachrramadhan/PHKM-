<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Tests\TestCase;

class HttpsProxyTest extends TestCase
{
    public function test_login_form_uses_https_and_secure_cookies_behind_cloudflare_tunnel(): void
    {
        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'SERVER_NAME' => '127.0.0.1',
            'SERVER_PORT' => '8001',
            'HTTP_HOST' => 'convenience-one-hay-beaver.trycloudflare.com',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.10',
        ])->get('http://convenience-one-hay-beaver.trycloudflare.com/login');

        $response->assertOk();
        $response->assertSee('action="https://convenience-one-hay-beaver.trycloudflare.com/login"', false);
        $response->assertSee('name="_token"', false);
        $response->assertDontSee('action="http://', false);

        $cookies = collect($response->headers->getCookies())->keyBy(fn ($c) => $c->getName());
        $this->assertTrue($cookies->has('XSRF-TOKEN'));
        $this->assertTrue($cookies->get('XSRF-TOKEN')->isSecure());
        $this->assertTrue($cookies->has(config('session.cookie')));
        $this->assertTrue($cookies->get(config('session.cookie'))->isSecure());
    }

    public function test_plain_http_localhost_keeps_non_secure_cookies_and_http_action(): void
    {
        $response = $this->withServerVariables([
            'REMOTE_ADDR' => '127.0.0.1',
            'SERVER_NAME' => '127.0.0.1',
            'SERVER_PORT' => '8001',
            'HTTP_HOST' => '127.0.0.1:8001',
        ])->get('http://127.0.0.1:8001/login');

        $response->assertOk();
        $response->assertSee('action="http://127.0.0.1:8001/login"', false);

        $cookies = collect($response->headers->getCookies())->keyBy(fn ($c) => $c->getName());
        $this->assertFalse($cookies->get('XSRF-TOKEN')->isSecure());
        $this->assertFalse($cookies->get(config('session.cookie'))->isSecure());
    }

    public function test_https_post_login_preserves_https_redirect_without_disabling_csrf(): void
    {
        $kernel = app(\Illuminate\Contracts\Http\Kernel::class);
        $request = new Request([], ['nip' => 'invalid', 'password' => ''], [], [], [], [
            'REQUEST_URI' => '/login',
            'REQUEST_METHOD' => 'POST',
            'REMOTE_ADDR' => '127.0.0.1',
            'SERVER_NAME' => '127.0.0.1',
            'SERVER_PORT' => '8001',
            'HTTP_HOST' => 'convenience-one-hay-beaver.trycloudflare.com',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.10',
        ]);

        // Ensure CSRF middleware itself is still attached to the web group and validates non-unit requests.
        $webMiddleware = $kernel->getMiddlewareGroups()['web'] ?? [];
        $this->assertContains(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, $webMiddleware);

        $response = $kernel->handle($request);
        $this->assertTrue($request->isSecure());
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringStartsWith(
            'https://convenience-one-hay-beaver.trycloudflare.com',
            (string) $response->headers->get('Location')
        );
    }
}
