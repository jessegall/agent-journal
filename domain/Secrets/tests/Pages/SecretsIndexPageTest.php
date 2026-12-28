<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Pages;

use Domain\Secrets\Http\Pages\SecretsIndexPage;
use Domain\Secrets\Models\Secret;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SecretsIndexPage::class)]
final class SecretsIndexPageTest extends EngineTestCase
{
    private const string VALUE = '  ghp_spaces-stay-around-this  ';

    public function test_a_secret_shows_its_name_and_none_of_its_token(): void
    {
        $this->fakeSecrets();
        $this->actor();
        $this->post('/secrets', ['name' => 'Build server', 'value' => self::VALUE]);

        $secret = Secret::query()->firstOrFail();

        $this->get('/secrets')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.label', 'Build server')
            ->where('results.items.0.line', static fn (string $line): bool => ! str_contains($line, $secret->id)));
    }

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
    }
}
