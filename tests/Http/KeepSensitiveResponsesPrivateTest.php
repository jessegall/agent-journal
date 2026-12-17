<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Middleware\KeepSensitiveResponsesPrivate;

#[EngineTest(KeepSensitiveResponsesPrivate::class)]
final class KeepSensitiveResponsesPrivateTest extends EngineTestCase
{
    public function test_the_answer_of_a_sensitive_route_is_never_stored_and_never_referred_to(): void
    {
        $this->withExceptionHandling();

        $response = $this->post(route('integrations.imports.credentials'));

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
    }

    public function test_the_answer_of_any_other_page_keeps_its_own_headers(): void
    {
        $this->actor();

        $response = $this->get(route('setup.accounts'));

        $this->assertNull($response->headers->get('Referrer-Policy'));
    }
}
