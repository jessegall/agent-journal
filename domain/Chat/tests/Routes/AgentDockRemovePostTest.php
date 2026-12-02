<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Routes;

use Domain\Chat\ChatDomain;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Commands\UndockSource\UndockSourceCommand;
use Domain\Chat\Enums\DockOutcome;
use Domain\Chat\Models\DockPlacement;
use Domain\Chat\Tests\Fixtures\ChatFixtures;
use Domain\Chat\Values\DockResult;
use Tests\Fixtures\Modules\Cards\CardsDomain;
use Tests\Fixtures\Modules\Notes\Models\Note;
use Tests\Fixtures\Modules\Notes\NotesDomain;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\InstallsNotesModule;
use Tests\Support\Seeding\TestJournal;

/**
 * An agent in a chat with the owner takes its note off the dock above their conversation.
 */
#[TestsRoute('POST', 'chat.agent.dock.remove')]
final class AgentDockRemovePostTest extends GuardedRouteEntryTestCase
{
    use InstallsNotesModule;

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
    }

    protected function tearDown(): void
    {
        $this->dropNotesTables();

        parent::tearDown();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $journal->fixtures(ChatFixtures::class)->pairChatBetween('Owner', 'Builder');
        $this->installNotesModule();
        $note = new Note(['text' => 'Ship the dock']);
        $note->saveFor($start->agent->id);

        $journal->actAsAgentIds($start->agent->id, $start->session->id)->run(
            new DockSourceCommand(null, Note::linkType(), $note->id),
        );

        $placement = DockPlacement::query()->sole();

        return RouteCall::as(Caller::Agent, $start)
            ->payload(['placement' => $placement->id, 'chat' => null, 'request_key' => 'dock-remove-1'])
            ->reply(UndockSourceCommand::class, DockResult::of(DockOutcome::Removed, $placement->id))
            ->expects(UndockSourceCommand::class, [
                'chat' => null,
                'placementId' => $placement->id,
                'type' => Note::linkType(),
                'id' => $note->id,
            ]);
    }
}
