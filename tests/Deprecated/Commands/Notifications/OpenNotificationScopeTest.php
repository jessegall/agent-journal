<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Notifications;

use App\Deprecated\Notifications\Commands\OpenNotificationScope\OpenNotificationScopeCommand;
use App\Deprecated\Notifications\Models\NotificationScope;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A recipient's first notification makes its scope of the key; every later one finds that scope, and another key or
 * recipient gets its own.
 */
#[TestsCommand(OpenNotificationScopeCommand::class)]
final class OpenNotificationScopeTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_recipient_has_one_scope_per_key(): void
    {
        $this->journal->owner()->idleAgent('Reader');
        $owner = $this->journal->actorCalled('Owner');
        $reader = $this->journal->actorCalled('Reader');

        $first = $this->journal->asSystem(new OpenNotificationScopeCommand($owner, 'journal'))->get();
        $again = $this->journal->asSystem(new OpenNotificationScopeCommand($owner, 'journal'))->get();
        $otherKey = $this->journal->asSystem(new OpenNotificationScopeCommand($owner, 'other'))->get();
        $otherRecipient = $this->journal->asSystem(new OpenNotificationScopeCommand($reader, 'journal'))->get();

        $this->assertSame($first->id, $again->id);
        $this->assertNotSame($first->id, $otherKey->id);
        $this->assertNotSame($first->id, $otherRecipient->id);
        $this->assertSame(3, NotificationScope::query()->count());
    }
}
