<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Agents\Inputs\StopRequested;
use App\Deprecated\Bus\Command;
use App\Deprecated\Drivers\Hooks\Enums\ReplyType;
use App\Deprecated\Drivers\Inputs\Dtos\StopDetail;
use App\Deprecated\Sessions\States\ProfileState;
use App\Deprecated\States\Contracts\Events\Event as JournalEvent;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\MessageLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\HookReplyOrigin;
use App\Deprecated\States\StartPayloads\SessionStart;
use App\Deprecated\States\StateBuilder;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\Agents\TestStart;
use Tests\Deprecated\Support\TestText;

/**
 * Asks the started agent's profile state about a stop and reads its answer the way the stack gathers it: a delegate
 * lets the stop through. The commands and events it answers with run as the hook's answer runs them, as the agent.
 */
trait RequestsTheProfileState
{
    /**
     * The profile state of each session asked, by session id, kept as its stack keeps it.
     *
     * @var array<string, ProfileState>
     */
    private array $profileStates = [];

    private function stop(TestStart $start, string $stopId): HookReplyOrigin
    {
        $hook = new HookIdentity($start->agent->id, $start->session->id, $stopId, 'digest');
        $start->startRequest($this->app);
        $stop = new StopRequested($hook, new StopDetail('turn', false, ''));
        $returned = $this->profileStateOf($start)->onStopRequested($stop);
        $reply = HookReplyOrigin::replying(
            $returned,
            ProfileState::class,
            'onStopRequested',
            new StackTarget($start->agent->id, $start->session->id),
        );

        foreach ($reply->effects() as $effect) {
            if ($effect instanceof Command) {
                $this->journal->runAsStart($start, $effect);
            }

            if ($effect instanceof JournalEvent) {
                Event::dispatch($effect);
            }
        }

        return $reply;
    }

    private function profileStateOf(TestStart $start): ProfileState
    {
        return $this->profileStates[$start->session->id] ??= $this->app->make(StateBuilder::class)
            ->makeAs(ProfileState::class, new SessionStart($start->session->target));
    }

    private function typeOf(HookReplyOrigin $reply): ReplyType
    {
        $type = $reply->decision()->map(fn (StateReplyDecision $decision) => $decision->replyType())->getOrElse(ReplyType::Delegate);

        return $type === ReplyType::Delegate ? ReplyType::Allow : $type;
    }

    /**
     * @return list<string>
     */
    private function messagesOf(HookReplyOrigin $reply): array
    {
        return array_map(fn (ContextLine|MessageLine $line) => TestText::words($line->text), $reply->lines());
    }
}
