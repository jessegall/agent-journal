<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Bus\Command;
use App\Bus\Contracts\CommandBus;
use App\Bus\RequestKey;
use App\Inboxes\Models\Inbox;
use App\Messages\Models\Message;
use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Commands\UndockSource\UndockSourceCommand;
use Domain\Chat\Data\DockResult;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Models\DockPlacement;
use Domain\Chat\Support\Docking\DockPageReader;
use Domain\Chat\Support\DockRequests;
use Domain\Chat\Support\Wire\EncodedCard;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Domain\Chat\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Fixtures\Agents\TestStart;
use Tests\Fixtures\Modules\Cards\CardsDomain;
use Tests\Fixtures\Modules\Notes\Models\Note;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Support\CommitsHookRows;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\InstallsNotesModule;

/**
 * A user docks a source in a conversation once: a second dock of it answers the placement it has, and an agent the
 * user cannot see or a conversation the user takes no part in is refused before anything is docked.
 */
#[TestsCommand(DockSourceCommand::class)]
final class DockSourceTest extends TestCase
{
    use CommitsHookRows;
    use InstallsNotesModule;

    private const string TITLE = 'Ship the dock';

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
        'dock_placements',
        'number_groups',
        'messages',
        'documents',
        'document_revisions',
        'document_drafts',
        'document_closes',
        'reports',
    ];

    private const string KEY = '01JD8X0G9M3QZ6V4K2DOCKADD01';

    private const string TASK_TITLE = 'Feed the cat';

    private User $owner;

    private string $agentId;

    private string $conversationId;

    private Note $note;

    private TestStart $start;

    private string $chatInboxId;

    private TestStart $agent;

    protected static function bootedDomains(): array
    {
        return [
            ...DomainBoot::withRequirements(ChatDomain::class, CardsDomain::class),
            ...DomainBoot::requiredBy(NotesDomain::class),
        ];
    }

    protected function tearDown(): void
    {
        $this->dropNotesTables();

        parent::tearDown();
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

        $this->note = new Note(['text' => self::TITLE]);
        $this->note->belongTo(ActorReference::of($this->owner));
        $this->note->save();
        $this->journal->actAsUserId($this->owner->id);
        $this->conversationId = $this->app->make(DockRequests::class)->inboxWith($this->agentId)->id;
    }

    public function test_a_second_dock_of_one_source_replies_its_one_placement(): void
    {
        $added = $this->runKeyed($this->dockNote(), (string) Str::ulid());
        $present = $this->runKeyed($this->dockNote(), (string) Str::ulid());

        $this->assertSame([DockOutcome::Added, DockOutcome::Present], [$added->outcome, $present->outcome]);

        $this->assertSame($added->placementId, $present->placementId);
        $dockPlacement = DockPlacement::query()->count();
        $this->assertSame(1, $dockPlacement);
    }

    public function test_an_agent_out_of_sight_is_refused_before_anything_is_docked(): void
    {
        $this->expectException(ChatUnavailable::class);

        try {
            $this->app->make(DockRequests::class)->inboxWith(strtolower((string) Str::ulid()));
        } finally {
            $dockPlacement = DockPlacement::query()->count();
            $this->assertSame(0, $dockPlacement);
        }
    }

    public function test_a_conversation_the_user_takes_no_part_in_is_refused(): void
    {
        $this->journal->idleAgent('Agent one')->idleAgent('Agent two');

        $strangers = $this->journal->fixtures(ChatFixtures::class)->pairChat(
            $this->journal->actorCalled('Agent one'),
            $this->journal->actorCalled('Agent two'),
        );

        $this->expectException(ChatUnavailable::class);

        $this->runKeyed(
            new DockSourceCommand($strangers->id, Note::linkType(), $this->note->id),
            (string) Str::ulid(),
        );
    }

    public function test_a_message_docked_from_its_row_replies_added_then_present_and_shows_its_first_line(): void
    {
        $owner = $this->journal->ownerUser();

        $session = $this->journal->idleAgent('Dock builder')
            ->startSession('Dock builder', 'Dock builder')
            ->sessionCalled('Dock builder');

        $message = $this->journal->inboxes()->postMessage(
            $this->journal->inboxes()->defaultOf(ActorReference::of($owner)),
            $owner,
            "Build ready\nAll checks passed.",
        );

        $inboxId = $this->journal->fixtures(ChatFixtures::class)->pairChat(
            ActorReference::of($owner),
            ActorReference::ofClass(Agent::class, $session->agent_id),
        )->id;

        $dock = new DockSourceCommand($inboxId, Message::linkType(), $message->id);
        $this->owner = $owner;
        $this->assertSame(DockOutcome::Added, $this->runKeyed($dock, (string) Str::ulid())->outcome);
        $this->assertSame(DockOutcome::Present, $this->runKeyed($dock, (string) Str::ulid())->outcome);

        $inbox = Inbox::query()->findOrFail($inboxId);
        $this->assertSame(['Build ready'], $this->dockedTitles($inbox));
    }

    public function test_notes_docked_by_the_owner_and_an_agent_show_each_side_only_what_it_can_read(): void
    {
        $this->owner = $this->journal->ownerUser();
        $this->agent = $this->journal->signedStart('Main agent', 'agent');

        $this->chatInboxId = $this->journal->fixtures(ChatFixtures::class)->pairChat(
            ActorReference::of($this->owner),
            ActorReference::of($this->agent->agent),
        )->id;

        $ownersNote = new Note(['text' => 'Water the plants']);
        $ownersNote->belongTo(ActorReference::of($this->owner));
        $ownersNote->save();
        $agentsNote = new Note(['text' => 'Feed the cat']);
        $agentsNote->saveFor($this->agent->agent->id);

        $this->runKeyed(
            new DockSourceCommand($this->chatInboxId, Note::linkType(), $ownersNote->id),
            (string) Str::ulid(),
        );

        $this->journal->keyed(
            fn () => $this->journal->runAsStart(
                $this->agent,
                new DockSourceCommand($this->chatInboxId, Note::linkType(), $agentsNote->id),
            ),
        );

        $this->agent->startRequest($this->app);

        $inbox = Inbox::query()->findOrFail($this->chatInboxId);

        $listed = $this->app->make(DockPageReader::class)
            ->of($inbox, DockPageReader::LARGEST_CARD_LIMIT)
            ->toArray();

        $this->assertSame(
            [['unavailable', ''], ['shown', self::TASK_TITLE]],
            array_map(fn (array $placement) => [
                $placement['status'],
                $placement['title'],
            ], $listed['placements']),
        );

        $placement = DockPlacement::query()->where('dockable_id', $agentsNote->id)->sole();

        $this->journal->keyed(fn () => $this->journal->runAsStart(
            $this->agent,
            new UndockSourceCommand($this->chatInboxId, $placement->id, Note::linkType(), $agentsNote->id),
        ));

        $dockPlacement = DockPlacement::query()->count();
        $this->assertSame(1, $dockPlacement);
    }

    private function noteOf(string $agentId): Note
    {
        $note = new Note(['text' => self::TITLE]);
        $note->saveFor($agentId);

        return $note;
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

    /**
     * @return list<string>
     */
    private function dockedTitles(Inbox $inbox): array
    {
        $cards = $this->journal->service(DockPageReader::class)->page($inbox, null)->cards;

        return array_map(fn (EncodedCard $card) => $card->accessibleName, $cards);
    }
}
