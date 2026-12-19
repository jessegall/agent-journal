<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Middleware\InertiaMiddleware;
use Inertia\Testing\AssertableInertia;

#[EngineTest(InertiaMiddleware::class)]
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
}
