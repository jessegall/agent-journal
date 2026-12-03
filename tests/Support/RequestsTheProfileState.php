<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Drivers\Hooks\Enums\AnswerType;
use App\Drivers\Inputs\Data\StopDetails;
use App\Sessions\States\ProfileState;
use App\States\Contracts\Events\Event as JournalEvent;
use App\States\Data\StackTarget;
use App\States\Decisions\ContextLine;
use App\States\Decisions\MessageLine;
use App\States\HookAnswerOrigin;
use App\States\StartPayloads\SessionStart;
use App\States\StateBuilder;
use App\Support\Command;
use App\Support\Decisions\Decision;
use App\Support\Inputs\Data\HookIdentity;
use App\Support\Inputs\StopRequested;
use Illuminate\Support\Facades\Event;
use Tests\Fixtures\Agents\TestStart;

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

    private function stop(TestStart $start, string $stopId): HookAnswerOrigin
    {
        $hook = new HookIdentity($start->agent->id, $start->session->id, $stopId, 'digest');
        $start->startRequest($this->app);
        $stop = new StopRequested($hook, new StopDetails('turn', false, ''));
        $answer = HookAnswerOrigin::answering(
            $this->profileStateOf($start)->onStopRequested($stop),
            ProfileState::class,
            'onStopRequested',
            new StackTarget($start->agent->id, $start->session->id),
        );

        foreach ($answer->effects() as $effect) {
            if ($effect instanceof Command) {
                $this->journal->runAsStart($start, $effect);
            }

            if ($effect instanceof JournalEvent) {
                Event::dispatch($effect);
            }
        }

        return $answer;
    }

    private function profileStateOf(TestStart $start): ProfileState
    {
        return $this->profileStates[$start->session->id] ??= $this->app->make(StateBuilder::class)
            ->makeAs(ProfileState::class, new SessionStart($start->session->target));
    }

    private function typeOf(HookAnswerOrigin $answer): AnswerType
    {
        $type = $answer->decision()->map(fn (Decision $decision) => $decision->answerType())->getOrElse(AnswerType::Delegate);

        return $type === AnswerType::Delegate ? AnswerType::Allow : $type;
    }

    /**
     * @return list<string>
     */
    private function messagesOf(HookAnswerOrigin $answer): array
    {
        return array_map(fn (ContextLine|MessageLine $line) => TestText::words($line->text), $answer->lines());
    }
}
