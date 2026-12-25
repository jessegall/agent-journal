<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Support;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\HookResponse;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\RecordHookCall\RecordHookCallCommand;
use App\Engine\Sessions\Contracts\RunTextLog;
use App\Engine\Sessions\Data\RunTextPieceData;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\WriteStoppedText;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/**
 * A turn of an agent in a terminal that shows what it writes, as its display passes it on.
 */
trait ShowsTurnTexts
{
    use SeedsAssignments;

    private string $runId;

    /**
     * Starts the terminal of an agent in a chat with the user, and its first turn.
     */
    private function startTurn(): void
    {
        $user = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Work'));
        $inbox = $this->domain(InboxesApi::class)->create(label: 'Story', members: [$user, $agent]);

        $this->runId = $this->dispatch(
            new CreateDriverRunCommand(
                $agent->actorId,
                InboxSubject::of($inbox->id),
                DriverRun::hashOf('token'),
                TerminalDriver::class,
                DriverRunType::Terminal,
            ),
        )->id;

        $this->prompt();
    }

    /**
     * Has the terminal pass on the next lines of a text, as its display shows them.
     */
    private function show(string $textId, int $index, string $words): void
    {
        $this->app->make(RunTextLog::class)->add($this->origin(), RunTextPieceData::new($textId, $index, $words));
    }

    /**
     * Has the driver report the next prompt, which starts a turn.
     */
    private function prompt(): void
    {
        $call = HookCall::ofHookType(HookType::PromptSubmitted);

        $this->dispatch(new RecordHookCallCommand($this->runId, $call, HookResponse::neutral()));
    }

    /**
     * Has the agent stop its turn, with what the journal decides about it.
     */
    private function stop(HookDecision $decision): void
    {
        $reason = $decision->isRefusal() ? new Some('Keep a memory first.') : new None();
        $call = HookCall::ofHookType(HookType::StopRequested);

        $this->dispatch(new RecordHookCallCommand($this->runId, $call, new HookResponse($decision, $reason)));
    }

    /**
     * Runs the job that waited since the stop.
     */
    private function writeStoppedText(): void
    {
        foreach (Queue::pushed(WriteStoppedText::class) as $job) {
            $this->app->call([$job, 'handle']);
        }
    }

    /**
     * The run and what it works for.
     */
    private function origin(): RunOrigin
    {
        return DriverRun::query()->findOrFail($this->runId)->origin();
    }

    /**
     * What stands in the messages, the oldest first.
     *
     * @return list<string>
     */
    private function bodies(): array
    {
        return DB::table('messages')->orderBy('id')->pluck('body')->all();
    }
}
