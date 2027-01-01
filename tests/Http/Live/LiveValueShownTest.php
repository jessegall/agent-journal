<?php

declare(strict_types=1);

namespace Tests\Http\Live;

use App\Http\Live\LiveValueShown;
use App\Http\Pages\PageObject;
use App\Http\Screens\PageRouteReader;
use Domain\Chat\Broadcasts\ChatAgentTurnShown;
use Domain\Chat\Data\ChatAgentTurnData;
use Domain\Chat\Http\Pages\ChatShowPage;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tools\PageReloads\LivePiece;
use Tools\PageReloads\SentPageReader;

/**
 * Holds every page to it: a value that fits in a broadcast comes with the broadcast, and no page asks the server for it.
 */
#[TestSubject(LiveValueShown::class)]
final class LiveValueShownTest extends EngineTestCase
{
    use SeedsInbox;

    /**
     * The values that would fit and are still fetched, with the events that have them fetched. This list only gets shorter:
     * a value that travels goes from it, and a new one never comes on it.
     */
    private const array STILL_FETCHED = [
        ChatShowPage::class => [
            'messageExtensions' => ['CommentEvent'],
            'pins' => ['ChatPinEvent', 'MessageContentEvent'],
            // An agent that is deleted is rare, where each run of an agent is a signal too.
            'layout' => ['InboxEvent', 'DockWaitEvent', 'ChatPreferenceEvent', 'AgentDeletionEvent'],
            'cardBadges' => [
                'StartedAgentAddedEvent',
                'StartedAgentGoneEvent',
                'AutomationEvent',
                'IntegrationAccountEvent',
                'RepositoryRequestEvent',
            ],
            'agentBar' => ['InboxEvent', 'MessageListEvent', 'AgentStartEvent', 'AgentDeletionEvent'],
            'agentStarts' => ['AgentStartEvent'],
            'newestEntries' => [
                'InboxEvent',
                'ChatEvent',
                'MessageReactionEvent',
                'StartedAgentGoneEvent',
                'MessageLineEvent',
            ],
            'missedReplies' => ['MessageLineEvent'],
            // An agent that is gone has no state to send.
            'dock' => ['DockItemEvent'],
            // A new account is rare, and only the page knows which the viewer may use.
            'agentMenu' => ['InboxMembershipEvent', 'AccountListEvent'],
            'agentUsage' => ['InboxEvent'],
            // What stands above the message box differs per viewer, such as who may end a guest's visit.
            'composerTop' => ['SharedChatEvent'],
            // Another name of the chat and its archiving are rare.
            'conversation' => ['InboxArchiveEvent', 'InboxRenameEvent'],
        ],
    ];

    /**
     * @param  class-string<PageObject>  $page
     */
    #[TestWith([ChatShowPage::class])]
    public function test_a_page_fetches_no_value_that_fits_in_a_broadcast(string $page): void
    {
        $viewer = $this->actingOwner();

        $this->inboxWith($viewer);

        $path = $this->app->make(PageRouteReader::class)->routeOf($page)->path;
        $pieces = $this->app->make(SentPageReader::class)->piecesOf($page, $path, $viewer)->get();
        $fetched = [];

        foreach (array_filter($pieces, static fn (LivePiece $piece): bool => $piece->fitsBroadcast()) as $piece) {
            if ($piece->fetchedAt() !== []) {
                $fetched[$piece->name] = $piece->fetchedAt();
            }
        }

        $this->assertSame(self::STILL_FETCHED[$page] ?? [], $fetched);
    }

    public function test_the_value_stands_under_its_name_and_one_that_is_too_big_is_left_for_the_page_to_read(): void
    {
        $turn = ChatAgentTurnData::none();
        $shown = new ChatAgentTurnShown(['viewer'], 'inbox:chat', $turn);

        $this->assertSame(['__inertia' => ['props' => ['agentTurn' => $turn->toArray()]]], $shown->broadcastWith());
        $this->assertTrue(LiveValueShown::isNamedBy('.'.$shown->broadcastAs()));

        $big = new readonly class(['viewer'], 'inbox:chat', str_repeat('a', LiveValueShown::BYTES_LIMIT)) extends LiveValueShown
        {
            protected static function valueName(): string
            {
                return 'big';
            }
        };

        $this->assertSame([], $big->broadcastWith());
    }
}
