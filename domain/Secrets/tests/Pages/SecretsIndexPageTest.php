<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Pages;

use Domain\Secrets\Http\Pages\SecretsIndexPage;
use Domain\Secrets\Models\Secret;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\PageTest;
use Tests\Support\EngineTestCase;

#[PageTest(SecretsIndexPage::class)]
final class SecretsIndexPageTest extends EngineTestCase
{
    private const string VALUE = '  ghp_spaces-stay-around-this  ';

    public function test_the_secrets_of_someone_else_do_not_exist(): void
    {
        $this->fakeSecrets();

        $this->actor();

        $this->post('/secrets', [
            'name' => 'Build server',
            'value' => self::VALUE,
        ]);

        $secret = Secret::query()->firstOrFail();

        $this->actingAs($this->newActor());
        $this->withExceptionHandling();

        $this->get('/secrets')->assertInertia(fn (AssertableInertia $page) => $page->has('results.items', 0));
        $this->get("/secrets/{$secret->id}")->assertNotFound();

        $this->post("/secrets/{$secret->id}/replace", ['value' => 'theirs'])->assertNotFound();

        $this->assertSame($secret->reference, $secret->fresh()->reference);
    }
}
