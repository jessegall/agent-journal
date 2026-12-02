<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use App\Bus\RequestKey;
use App\Models\Access\User;
use App\Models\Agents\Agent;
use App\Support\ActorReference;
use App\Support\Command;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Commands\UndockSource\UndockSourceCommand;
use Domain\Chat\Models\DockPlacement;
use Domain\Chat\Support\DockRequests;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Domain\Chat\Tests\TestCase;
use Domain\Chat\Values\DockResult;
use Illuminate\Support\Str;
use Tests\Fixtures\Modules\Cards\CardsDomain;
use Tests\Fixtures\Modules\Notes\Models\Note;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Support\CommitsHookRows;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\InstallsNotesModule;

/**
 * A user undocks a placement: undocking on chat's own page returns there, a retried dock under the first key answers
 * the first time even after the placement is gone, and a guessed placement is nothing to act on.
 */
#[TestsCommand(UndockSourceCommand::class)]
final class UndockSourceTest extends TestCase
{
    use CommitsHookRows;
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
        'command_receipts',
        'links',
        'dock_placements',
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
            ...DomainBoot::withRequirements(ChatDomain::class, CardsDomain::class),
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

        $this->journal->fixtures(ChatFixtures::class)->pairChat(
            ActorReference::of($this->owner),
            ActorReference::ofClass(Agent::class, $this->agentId),
        );

        $this->note = new Note(['text' => 'Ship the dock']);
        $this->note->belongTo(ActorReference::of($this->owner));
        $this->note->save();
        $this->journal->actAsUserId($this->owner->id);
        $this->conversationId = $this->app->make(DockRequests::class)->inboxWith($this->agentId)->id;
    }

    protected function tearDown(): void
    {
        $this->dropNotesTables();

        parent::tearDown();
    }

    public function test_a_retried_dock_after_its_removal_answers_the_first_time_and_docks_nothing(): void
    {
        $key = (string) Str::ulid();
        $added = $this->runKeyed($this->dockNote(), $key);

        $this->runKeyed(
            new UndockSourceCommand($this->conversationId, (string) $added->placementId, Note::linkType(), $this->note->id),
            (string) Str::ulid(),
        );

        $retried = $this->runKeyed($this->dockNote(), $key);

        $this->assertEquals($added, $retried);
        $dockPlacement = DockPlacement::query()->count();
        $this->assertSame(0, $dockPlacement);
    }

    public function test_a_guessed_placement_is_nothing_to_act_on(): void
    {
        $this->runKeyed($this->dockNote(), (string) Str::ulid());

        $guessed = $this->runKeyed(
            new UndockSourceCommand(
                $this->conversationId,
                strtolower((string) Str::ulid()),
                Note::linkType(),
                $this->note->id,
            ),
            (string) Str::ulid(),
        );

        $this->assertEquals(DockResult::unavailable(), $guessed);
        $dockPlacement = DockPlacement::query()->count();
        $this->assertSame(1, $dockPlacement);
    }

    private function dockNote(): DockSourceCommand
    {
        return new DockSourceCommand($this->conversationId, Note::linkType(), $this->note->id);
    }

    /**
     * @param  Command<DockResult>  $command
     */
    private function runKeyed(Command $command, string $key): DockResult
    {
        $this->journal->actAsUserId($this->owner->id);

        return $this->app->make(RequestKey::class)->within($key, fn () => $this->app->make(CommandBus::class)->run($command));
    }
}
