<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Web;

use App\Agents\Events\AgentProjectsChanged;
use App\Deprecated\Http\Contracts\ListAudience;
use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Events\LiveValueInvalidated;
use App\Deprecated\Http\Listeners\BroadcastPageChange;
use App\Deprecated\Http\UserChannel;
use App\Messages\Contracts\AdmittedAudience;
use Illuminate\Broadcasting\PrivateChannel;
use Tests\Fixtures\Web\Lists\FixedAudience;
use Tests\Fixtures\Web\Lists\ListReadersByEvent;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * An agent moved between projects refreshes the agent list of every project it left or joined, each only for the
 * users who may read that list, and the global list; a user who reads neither project's list gets none of them.
 */
#[TestsMachinery(BroadcastPageChange::class)]
final class BroadcastPageChangeListsTest extends TestCase
{
    public function test_a_moved_agent_refreshes_the_lists_before_and_after_for_their_readers_only(): void
    {
        $before = PageData::AgentsList->eventNameFor('left');
        $after = PageData::AgentsList->eventNameFor('joined');
        $global = PageData::AgentsList->eventName();
        $this->app->instance(AdmittedAudience::class, new FixedAudience(['old', 'new', 'both', 'bystander']));
        $this->app->instance(ListAudience::class, new ListReadersByEvent([
            $global => ['old', 'new', 'both'],
            $before => ['old', 'both'],
            $after => ['new', 'both'],
        ]));

        $broadcasts = iterator_to_array($this->app->make(BroadcastPageChange::class)->handle(
            new AgentProjectsChanged('agent', 'joined', ['joined'], 'global', ['left']),
        ), false);

        $this->assertSame(
            [
                $global => self::channelsOf('old', 'new', 'both'),
                $before => self::channelsOf('old', 'both'),
                $after => self::channelsOf('new', 'both'),
            ],
            $this->listenersByEvent($broadcasts),
        );
    }

    /**
     * @param  list<object>  $broadcasts
     * @return array<string, list<string>>
     */
    private function listenersByEvent(array $broadcasts): array
    {
        $listeners = [];

        foreach ($broadcasts as $broadcast) {
            if (! $broadcast instanceof LiveValueInvalidated) {
                continue;
            }

            $listeners[$broadcast->broadcastAs()] = array_map(
                fn (PrivateChannel $channel) => $channel->name,
                $broadcast->broadcastOn(),
            );
        }

        return $listeners;
    }

    /**
     * @return list<string>
     */
    private static function channelsOf(string ...$userIds): array
    {
        return array_map(fn (string $id) => 'private-'.UserChannel::nameFor($id), array_values($userIds));
    }
}
