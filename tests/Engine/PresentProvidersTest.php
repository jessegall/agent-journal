<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Drivers\Accounts\PresentProviders;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PresentProviders::class)]
final class PresentProvidersTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_user_has_the_drivers_they_have_an_account_for(): void
    {
        $user = $this->actor();

        $this->assertSame([], $this->keysFor($user->actorId()));
        $this->assertSame(['claude', 'codex'], $this->namedKeys());

        $this->codexAccount('Work');

        $this->assertSame(['codex'], $this->keysFor($user->actorId()));
        $this->assertSame(['codex'], $this->namedKeys());

        $this->heldAccount(new ClaudeAccountProvider(), 'Home');

        $this->assertSame(['claude', 'codex'], $this->keysFor($user->actorId()));
    }

    /**
     * @return list<string>
     */
    private function keysFor(string $actorId): array
    {
        return array_map(
            static fn (AccountProvider $provider): string => $provider->key(),
            $this->app->make(PresentProviders::class)->forActor($actorId),
        );
    }

    /**
     * @return list<string>
     */
    private function namedKeys(): array
    {
        return array_map(
            static fn (AccountProvider $provider): string => $provider->key(),
            $this->app->make(PresentProviders::class)->named(),
        );
    }
}
