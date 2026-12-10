<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Machinery;

use App\Deprecated\Http\Enums\PageData;
use App\Deprecated\Http\Events\LiveValueInvalidated;
use App\Deprecated\Http\Listeners\BroadcastPageChange;
use App\Deprecated\Http\Navigation\Contracts\ClientUpdate;
use App\Deprecated\Http\UserChannel;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Events\ProfileDraftChanged;
use Domain\Profiles\Tests\TestCase;
use Domain\Scripts\Events\ScriptTestProgressed;
use Domain\Scripts\Events\ScriptTestQueued;
use Illuminate\Broadcasting\PrivateChannel;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * A script fact reaches only the admitted owner, under the event of its own profile: the editor open on another
 * profile listens to a different name, and a member who may not open the editor is never sent it.
 */
#[TestsMachinery(BroadcastPageChange::class)]
final class BroadcastPageChangeTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_draft_edit_of_one_profile_reaches_only_that_profiles_editor_and_its_admitted_owner(): void
    {
        $this->journal->owner()->installProfiles()->user('Member');
        $edited = new ProfileDraftChanged(StartProfileKey::fromString('agent'), 2, 1);

        $delivered = $this->deliveryOf($edited);

        $this->assertSame([PageData::ProfileScript->eventNameFor('agent')], array_keys($delivered));
        $this->assertNotSame(PageData::ProfileScript->eventNameFor('draft-test'), $edited->eventName());
        $this->assertSame([$this->channelOf($this->journal->ownerUser()->id)], $delivered[$edited->eventName()]);
        $member = $this->channelOf($this->journal->userCalled('Member')->id);
        $this->assertNotContains($member, $delivered[$edited->eventName()]);
    }

    public function test_queuing_advancing_and_cancelling_a_test_name_the_tested_profile(): void
    {
        $this->journal->owner()->installProfiles()->user('Member');
        $expected = PageData::ScriptTests->eventNameFor('agent');

        foreach ([new ScriptTestQueued('run', 'agent'), new ScriptTestProgressed('run', 'agent')] as $fact) {
            $delivered = $this->deliveryOf($fact);

            $this->assertSame([$expected], array_keys($delivered));
            $this->assertSame([$this->channelOf($this->journal->ownerUser()->id)], $delivered[$expected]);
        }
    }

    /**
     * The channels each yielded invalidation is sent on, by its event name.
     *
     * @return array<string, list<string>>
     */
    private function deliveryOf(ClientUpdate $fact): array
    {
        $delivered = [];

        foreach ($this->app->make(BroadcastPageChange::class)->handle($fact) as $event) {
            $this->assertInstanceOf(LiveValueInvalidated::class, $event);
            $delivered[$event->broadcastAs()] = array_map($this->nameOf(...), $event->broadcastOn());
        }

        return $delivered;
    }

    private function nameOf(PrivateChannel $channel): string
    {
        return $channel->name;
    }

    private function channelOf(string $userId): string
    {
        return new PrivateChannel(UserChannel::nameFor($userId))->name;
    }
}
