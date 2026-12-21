<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Chat;

use Domain\Secrets\Chat\InsertSecret;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(InsertSecret::class)]
final class InsertSecretTest extends EngineTestCase
{
    use SeedsSecrets;

    public function test_the_message_field_gets_the_lock_with_the_names_of_the_viewers_secrets_alone(): void
    {
        $this->fakeSecrets();

        $this->actor();

        $secret = $this->savedSecret('first');

        $this->get('/secrets')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('composer.insertion.path', $this->app->make(InsertSecret::class)->component()->path)
            ->where('composer.names', [$secret->token() => 'Build server'])
            ->missing('secretChoices')
            ->reloadOnly('secretChoices', fn (AssertableInertia $reload) => $reload
                ->has('secretChoices', 1)
                ->where('secretChoices.0.token', $secret->token())));

        $this->actingAs($this->newActor());

        $this->get('/secrets')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('composer.names', [])
            ->reloadOnly('secretChoices', fn (AssertableInertia $reload) => $reload->has('secretChoices', 0)));
    }
}
