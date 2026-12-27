<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Tests\Support;

use Domain\JournalLinks\Support\LinkSecret;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(LinkSecret::class)]
final class LinkSecretTest extends EngineTestCase
{
    public function test_a_secret_holds_256_random_bits_in_letters_an_address_may_hold(): void
    {
        $secret = LinkSecret::make();

        $this->assertMatchesRegularExpression('/^'.LinkSecret::PATTERN.'$/D', $secret);
        $this->assertSame(32, strlen((string) base64_decode(strtr($secret, '-_', '+/'), true)));
        $this->assertNotSame($secret, LinkSecret::make());
    }

    public function test_the_digest_does_not_hold_the_secret(): void
    {
        $secret = LinkSecret::make();

        $this->assertSame(hash('sha256', $secret), LinkSecret::digestOf($secret));
        $this->assertStringNotContainsString($secret, LinkSecret::digestOf($secret));
    }
}
