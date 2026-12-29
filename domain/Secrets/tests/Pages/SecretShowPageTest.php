<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Pages;

use Domain\Secrets\Http\Pages\SecretShowPage;
use Domain\Secrets\Models\Secret;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SecretShowPage::class)]
final class SecretShowPageTest extends EngineTestCase
{
    private const string VALUE = '  ghp_spaces-stay-around-this  ';

    public function test_a_saved_secret_shows_its_token_and_never_its_value(): void
    {
        $secrets = $this->fakeSecrets();
        $owner = $this->actor();

        $saved = $this->post('/secrets', [
            'name' => 'Build server',
            'value' => self::VALUE,
        ]);

        $secret = Secret::query()->forActor($owner)->firstOrFail();

        $saved->assertRedirect()->assertSessionMissing('_old_input');

        $this->assertSame(self::VALUE, $secrets->open($secret->reference, "personal/{$owner->actorId()}"));

        $page = $this->get("/secrets/{$secret->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 1)
            ->where('title', $secret->name)
            ->where('reader.title', $secret->name));

        $content = (string) $page->getContent();

        $this->assertStringContainsString($secret->token(), $content);
        $this->assertStringNotContainsString(trim(self::VALUE), $content);
        $this->assertStringNotContainsString($secret->reference, $content);
        $this->assertArrayNotHasKey('reference', $secret->asResource()->toArray());
    }
}
