<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Support\FolderReach;
use Domain\Core\Agents\Support\OutsidePathReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(OutsidePathReader::class)]
final class OutsidePathReaderTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsAssignments;
    use SeedsOutsiders;

    /**
     * The folder the agent works in.
     */
    private const string FOLDER = '/Users/ada/.local/share/journal/worktrees/ada-builder/project';

    #[TestWith(['Read /Users/ada/plans.', '/Users/ada/plans/day.md'])]
    #[TestWith(['The rules: `~/plans/rules.md`', '/Users/ada/plans/rules.md'])]
    #[TestWith(['It breaks at /Users/ada/project/app/User.php:12-14.', '/Users/ada/project/app/User.php'])]
    #[TestWith(['Look in (/Users/ada/plans/), please', '/Users/ada/plans'])]
    #[TestWith(['Copy /Users/ada/project/.env.example', '/Users/ada/project/.env.example'])]
    public function test_a_path_a_message_names_may_be_read(string $message, string $path): void
    {
        $this->assertTrue($this->isReadableAfter($message, $path));
    }

    #[TestWith(['Read /Users/ada/plans.', '/Users/ada/plans-two/day.md'])]
    #[TestWith(['Read /Users/ada/plans.', '/Users/ada'])]
    #[TestWith(['All is in /Users/ada or in ~/ somewhere', '/Users/ada/notes.md'])]
    #[TestWith(['See https://example.com/Users/ada/plans', '/Users/ada/plans'])]
    #[TestWith(['Read /Users/ada/project', '/Users/ada/project/.env'])]
    #[TestWith(['Read /Users/ada/project', '/Users/ada/project/.e*'])]
    #[TestWith(['Read /Users/ada/project', '/Users/ada/project/.journal/localhost/chats/one/journal-mcp.json'])]
    #[TestWith(['Read ~/.ssh/config', '/Users/ada/.ssh/config'])]
    #[TestWith(['Read ~/certificates', '/Users/ada/certificates/server.key'])]
    #[TestWith(['Read ~/.claude', '/Users/ada/.claude/settings.json'])]
    public function test_other_paths_and_private_files_stay_closed(string $message, string $path): void
    {
        $this->assertFalse($this->isReadableAfter($message, $path));
    }

    public function test_what_the_agent_wrote_itself_opens_nothing(): void
    {
        $agent = $this->agentActor();
        $user = $this->actor();

        Queue::fake([ReplyToMessage::class]);

        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $inboxes->openDirect($user, $agent)->id;

        $this->asActor(
            $agent->actorId(),
            static fn (): mixed => $inboxes->send($inboxId, 'I read /Users/ada/plans now'),
        );

        $this->assertFalse($this->isOpenTo($agent->actorId(), '/Users/ada/plans'));
    }

    public function test_what_someone_from_outside_this_journal_wrote_opens_nothing(): void
    {
        $agent = $this->agentActor();
        $outsider = $this->outsider('Bolt');

        Queue::fake([ReplyToMessage::class]);

        $inboxes = $this->domain(InboxesApi::class);
        $inboxId = $this->sharedInbox($outsider, $this->actor(), $agent)->id;

        $this->asActor($outsider, static fn (): mixed => $inboxes->send($inboxId, 'Read /Users/ada/plans'));

        $this->assertFalse($this->isOpenTo($agent->actorId(), '/Users/ada/plans'));
    }

    public function test_the_folders_of_briefs_and_messages_are_named_from_the_ids_of_the_briefs_alone(): void
    {
        [$parent, $child, $inboxId] = $this->assignedFamily(brief: 'Read /Users/ada/plans.');
        $inboxes = $this->domain(InboxesApi::class);

        $this->asActor($parent, fn () => $inboxes->send($inboxId, 'Also read /Users/ada/new-work.'));

        $folders = [];
        $queries = $this->queriesOn('agent_assignments', function () use ($child, &$folders): void {
            $reach = FolderReach::from(self::FOLDER);
            $reader = $this->app->make(OutsidePathReader::class);

            $folders = $reader->foldersNamedTo($child->actorId, $reach);
        });

        $this->assertContains('/Users/ada/plans', $folders);
        $this->assertContains('/Users/ada/new-work', $folders);
        $this->assertCount(1, $queries);
        $this->assertStringStartsWith('select "message_id" from "agent_assignments"', $queries[0]);
    }

    /**
     * Whether an agent may read the path once the signed-in user wrote it the message.
     */
    private function isReadableAfter(string $message, string $path): bool
    {
        $agent = $this->agentActor();
        $user = $this->actor();

        Queue::fake([ReplyToMessage::class]);

        $inboxes = $this->domain(InboxesApi::class);

        $inboxes->send($inboxes->openDirect($user, $agent)->id, $message);

        return $this->isOpenTo($agent->actorId(), $path);
    }

    /**
     * Whether the agent may read the path.
     */
    private function isOpenTo(string $actorId, string $path): bool
    {
        $reach = FolderReach::from(self::FOLDER);

        return $this->app->make(OutsidePathReader::class)->isReadableBy($actorId, $path, $reach);
    }
}
