<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Deprecated\Bus\Command;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\RequestKey;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Commands\UndockSource\UndockSourceCommand;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Models\DockEntry;
use Domain\Chat\Tests\Fixtures\ChatFixtureBuilder;
use Domain\Chat\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Fixtures\Modules\DispatchFixture\DispatchFixtureDomain;
use Tests\Fixtures\Modules\Notes\Models\Note;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\InstallsNotesModule;

/**
 * A user undocks a entry: undocking on chat's own page returns there, a retried dock under the first key answers
 * the first time even after the entry is gone, and a guessed entry is nothing to act on.
 */
#[TestsCommand(UndockSourceCommand::class)]
final class UndockSourceTest extends TestCase
{
    use CommitsHookRecords;
    use InstallsNotesModule;

    private const array TABLES = [
        'users',
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'inboxes',
        'inbox_members',
        'assignments',
        'shell_receipts',
        'links',
        'dock_entries',
    ];

    private User $owner;

    private string $agentId;

    private string $conversationId;

    private Note $note;

    /**
     * Chat, and what the notes module requires, since a note is what these tests dock.
     */
    protected static function bootedDomains(): array
    {
        return [
            ...DomainBoot::withRequirements(ChatDomain::class, DispatchFixtureDomain::class),
            ...DomainBoot::requiredBy(NotesDomain::class),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->createNotesTables();
        $this->installNotesModule();
        $this->owner = $this->journal->owner()->ownerUser();

        $this->agentId = $this->journal->idleAgent('Builder')
            ->startSession('Builder', 'Builder')
            ->sessionCalled('Builder')->agent_id;

        $inbox = $this->journal->fixtures(ChatFixtureBuilder::class)->pairChat(
            ActorReference::of($this->owner),
            ActorReference::ofClass(Agent::class, $this->agentId),
        );

        $this->note = new Note(['text' => 'Ship the dock']);
        $this->note->belongTo(ActorReference::of($this->owner));
        $this->note->save();
        $this->journal->actAsUserId($this->owner->id);
        $this->conversationId = $inbox->id;
    }

    protected function tearDown(): void
    {
        $this->dropNotesTables();

        parent::tearDown();
    }

    public function test_a_retried_dock_after_its_removal_replies_the_first_time_and_docks_nothing(): void
    {
        $key = (string) Str::ulid();
        $added = $this->runKeyed($this->dockNote(), $key);

        $this->runKeyed(
            new UndockSourceCommand($this->conversationId, (string) $added->entryId, $this->note),
            (string) Str::ulid(),
        );

        $retried = $this->runKeyed($this->dockNote(), $key);

        $this->assertEquals($added, $retried);
        $dockEntry = DockEntry::query()->count();
        $this->assertSame(0, $dockEntry);
    }

    public function test_a_guessed_entry_is_nothing_to_act_on(): void
    {
        $this->runKeyed($this->dockNote(), (string) Str::ulid());

        $entryId = strtolower((string) Str::ulid());
        $guessed = $this->runKeyed(
            new UndockSourceCommand(
                $this->conversationId,
                $entryId,
                $this->note,
            ),
            (string) Str::ulid(),
        );

        $this->assertEquals(DockResult::unavailable(), $guessed);
        $dockEntry = DockEntry::query()->count();
        $this->assertSame(1, $dockEntry);
    }

    private function dockNote(): DockSourceCommand
    {
        return new DockSourceCommand($this->conversationId, $this->note);
    }

    /**
     * @param  Command<DockResult>  $command
     */
    private function runKeyed(Command $command, string $key): DockResult
    {
        $this->journal->actAsUserId($this->owner->id);

        return $this->app->make(RequestKey::class)->within($key, fn () => $this->app->make(CommandBus::class)->run($command)->get());
    }
}
