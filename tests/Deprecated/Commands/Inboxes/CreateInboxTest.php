<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Inboxes;

use App\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * An empty inbox is made under its label.
 */
#[TestsCommand(CreateInboxCommand::class)]
final class CreateInboxTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_inbox_is_made_under_its_label(): void
    {
        $created = $this->journal->owner()->asSystem(new CreateInboxCommand('Release room'))->get();

        $this->assertSame('Release room', InboxResolver::one($created->id)->resolve()->label);
    }
}
