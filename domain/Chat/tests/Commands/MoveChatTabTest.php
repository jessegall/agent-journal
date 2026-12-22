<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\RecordMissing;
use Domain\Chat\Commands\MoveChatTab\MoveChatTabCommand;
use Domain\Chat\Commands\PinChat\PinChatCommand;
use Domain\Chat\Commands\UnpinChat\UnpinChatCommand;
use Domain\Chat\Data\ChatTabData;
use Domain\Chat\Events\ChatTabMoved;
use Domain\Chat\Exceptions\ChatPreferenceRefused;
use Domain\Chat\Support\ChatTabReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(MoveChatTabCommand::class)]
final class MoveChatTabTest extends EngineTestCase
{
    public function test_the_actor_moves_a_tab_between_two_others_and_to_both_ends(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $inboxes->create(label: 'First', members: [$actor]);

        $this->travel(1)->seconds();

        $second = $inboxes->create(label: 'Second', members: [$actor]);

        $this->travel(1)->seconds();

        $third = $inboxes->create(label: 'Third', members: [$actor]);

        $this->recordEvents();

        $this->dispatch(new MoveChatTabCommand($third->id, new Some($first->id), new Some($second->id)));

        $this->assertSame([$first->id, $third->id, $second->id], $this->tabOrder($actor));
        $this->assertRaised(ChatTabMoved::class);

        $this->dispatch(new MoveChatTabCommand($third->id, None::create(), new Some($first->id)));

        $this->assertSame([$third->id, $first->id, $second->id], $this->tabOrder($actor));

        $this->dispatch(new MoveChatTabCommand($third->id, new Some($second->id)));

        $this->assertSame([$first->id, $second->id, $third->id], $this->tabOrder($actor));
    }

    public function test_a_tab_is_not_moved_beside_an_inbox_that_is_gone_or_left(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $inboxes->create('First', $actor);
        $deleted = $inboxes->create('Second', $actor);
        $left = $inboxes->create('Third', $this->newActor());
        $order = $this->tabOrder($actor);

        $inboxes->delete($deleted->id);

        $this->assertThrows(
            fn () => $this->dispatch(new MoveChatTabCommand($first->id, new Some($deleted->id))),
            RecordMissing::class,
        );
        $this->assertThrows(
            fn () => $this->dispatch(new MoveChatTabCommand($first->id, new None(), new Some($left->id))),
            ChatPreferenceRefused::class,
        );
        $this->assertSame([$first->id], array_values(array_intersect($order, $this->tabOrder($actor))));
    }

    public function test_a_pinned_tab_keeps_its_new_position_when_unpinned(): void
    {
        $actor = $this->actor();
        $inboxes = $this->domain(InboxesApi::class);
        $first = $inboxes->create('First', $actor);

        $this->travel(1)->seconds();

        $second = $inboxes->create('Second', $actor);

        $this->dispatch(new PinChatCommand($first->id));
        $this->dispatch(new PinChatCommand($second->id));
        $this->dispatch(new MoveChatTabCommand($second->id, new None(), new Some($first->id)));

        $this->assertSame([$second->id, $first->id], $this->tabOrder($actor));

        $this->dispatch(new UnpinChatCommand($first->id));
        $this->dispatch(new UnpinChatCommand($second->id));

        $this->assertSame([$second->id, $first->id], $this->tabOrder($actor));
        $this->assertDatabaseCount('chat_preferences', 1);
    }

    public function test_an_actor_outside_the_chat_is_refused(): void
    {
        $owner = $this->actor();
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Talk', members: [$owner]);
        $stranger = $this->newActor();

        $this->expectException(ChatPreferenceRefused::class);

        $this->asActor($stranger, fn () => $this->dispatch(new MoveChatTabCommand($inbox->id)));
    }

    /**
     * The ids of the actor's open tabs from the first to the last.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private function tabOrder(Actor $actor): array
    {
        $tabs = $this->app->make(ChatTabReader::class)->tabsWithNewChat($actor);
        array_pop($tabs);

        return array_map(static fn (ChatTabData $tab): string => $tab->key, $tabs);
    }
}
