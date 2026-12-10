<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Access;

use App\Deprecated\Access\Commands\DisableUser\DisableUserCommand;
use App\Deprecated\Access\Commands\EnableUser\EnableUserCommand;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner enables a disabled account again by its address; an address no account has is refused.
 */
#[TestsCommand(EnableUserCommand::class)]
final class EnableUserTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_disabled_account_is_enabled_again(): void
    {
        $this->journal->owner()->user('Guest');
        $guest = $this->journal->userCalled('Guest');
        $this->journal->asOwner(new DisableUserCommand($guest->email));

        $this->journal->asOwner(new EnableUserCommand($guest->email));

        $this->assertNull($guest->refresh()->disabled_at);
    }

    public function test_an_unknown_address_is_refused(): void
    {
        $this->journal->owner();

        $this->assertThrows(
            fn () => $this->journal->asOwner(new EnableUserCommand('nobody@example.test')),
            RecordUnavailable::class,
        );
    }
}
