<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Http\Middleware\InertiaMiddleware;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InertiaMiddleware::class)]
final class InertiaMiddlewareTest extends EngineTestCase
{
    public function test_the_browser_keeps_pages_encrypted_on_an_address_it_treats_as_secure(): void
    {
        $this->actor();

        $response = $this->get('/settings', ['Sec-Fetch-Site' => 'same-origin']);

        $this->assertArrayHasKey('encryptHistory', AssertableInertia::fromTestResponse($response)->toArray());
    }

    public function test_pages_stay_unencrypted_on_a_plain_http_address_where_the_browser_cannot_encrypt(): void
    {
        $this->actor();

        $response = $this->get('/settings');

        $this->assertArrayNotHasKey('encryptHistory', AssertableInertia::fromTestResponse($response)->toArray());
    }

    public function test_the_development_tools_are_off_until_a_developer_turns_them_on(): void
    {
        $this->assertFalse((require config_path('inertia.php'))['devtools']['enabled']);
        $this->assertFalse((require config_path('boost.php'))['enabled']);

        $addresses = array_map(static fn ($route): string => $route->uri(), Route::getRoutes()->getRoutes());

        $this->assertSame([], preg_grep('#^(_inertia|_boost)/#', $addresses));
    }
}
