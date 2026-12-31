<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\ProviderPatience;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Resources\DriverRunHookCallResource;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Data\AgentWaitData;
use Domain\Core\Agents\Enums\AgentWaitReason;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Turns\StartRecorder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Has an agent say that its provider did not answer yet, when nothing came of its turn since the prompt.
 */
final class LookForFirstAnswer implements BusMessage, ShouldQueue
{
    use Queueable;

    /**
     * @param  string  $runId
     * @param  string  $promptId  the hook call that began the turn
     * @param  CarbonImmutable  $dueAt
     */
    public function __construct(
        public readonly string $runId,
        public readonly string $promptId,
        public readonly CarbonImmutable $dueAt,
    ) {}

    /**
     * The look at the turn that begins now, once its provider had the time to answer.
     */
    public static function afterPrompt(string $runId, string $promptId): self
    {
        $dueAt = CarbonImmutable::now()->addSeconds(ProviderPatience::SILENT_SECONDS);

        return new self($runId, $promptId, $dueAt)->delay($dueAt);
    }

    /**
     * Records the wait, unless the turn is over or something came of it.
     */
    public function handle(DriverRunStore $runs, StartRecorder $starts): void
    {
        // A queue that runs work at once looks too early.
        if (CarbonImmutable::now()->isBefore($this->dueAt)) {
            return;
        }

        $filters = DriverRunFilters::all()->only($this->runId)->open()->withActivity();

        foreach ($runs->findFirst($filters) as $run) {
            if ($this->isSilent($run, $runs)) {
                $this->say($run, $starts);
            }
        }
    }

    /**
     * Whether the turn still runs and reported nothing since its prompt.
     */
    private function isSilent(DriverRunContract $run, DriverRunStore $runs): bool
    {
        return $run->isInTurn
            && $runs->newestPromptOf($run->origin())->filter($this->isNewest(?, $run))->isDefined();
    }

    /**
     * Whether the prompt is the one of this turn and the last the run reported.
     */
    private function isNewest(DriverRunHookCallResource $prompt, DriverRunContract $run): bool
    {
        return $prompt->id === $this->promptId && $run->newestCallNumber->isSameAs(new Some($prompt->number));
    }

    /**
     * Records in the inbox of the turn that its provider did not answer yet.
     */
    private function say(DriverRunContract $run, StartRecorder $starts): void
    {
        $provider = new ($run->driver::provider())();
        $wait = AgentWaitData::for(AgentWaitReason::ProviderSilent, new Some($provider->mark()->label));

        foreach (InboxSubject::inboxIdOf($run->subject) as $inboxId) {
            $starts->waitForProvider($run->actorId, $inboxId, $wait);
        }
    }
}
