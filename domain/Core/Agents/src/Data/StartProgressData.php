<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Enums\AgentWaitReason;
use Domain\Core\Agents\Enums\StartStepStatus;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;

/**
 * One step of an agent's start: how far it is, and since when.
 */
final class StartProgressData extends JournalData
{
    /**
     * @param  StartStep  $step
     * @param  StartStepStatus  $status
     * @param  CarbonImmutable  $changedAt
     * @param  Option<string>  $holderName  who works in the folder the step waits for, or the machine it waits for
     * @param  Option<AgentWaitData>  $providerWait  why the provider does not answer; none for any other step
     */
    public function __construct(
        public readonly StartStep $step,
        public readonly StartStepStatus $status,
        public readonly CarbonImmutable $changedAt,
        public readonly Option $holderName = new None(),
        #[WithCastAndTransformer(OptionCast::class, AgentWaitData::class)]
        public readonly Option $providerWait = new None(),
    ) {}

    /**
     * The step that has the status from now on.
     */
    public static function startingNow(StartStep $step, StartStepStatus $status): self
    {
        return new self($step, $status, CarbonImmutable::now());
    }

    /**
     * The step moved to the status; one that has it already keeps since when.
     */
    public function movedTo(StartStepStatus $status): self
    {
        if ($this->status->is($status)) {
            return $this;
        }

        return self::startingNow($this->step, $status);
    }

    /**
     * The step with who works in the folder it waits for.
     *
     * @param  Option<string>  $holderName
     * @return self
     */
    public function heldBy(Option $holderName): self
    {
        return clone ($this, ['holderName' => $holderName]);
    }

    /**
     * The step with why the provider keeps it waiting.
     *
     * @param  Option<AgentWaitData>  $wait
     * @return self
     */
    public function keptBy(Option $wait): self
    {
        return clone ($this, ['providerWait' => $wait]);
    }

    /**
     * What the agent waits for at this step; none for a step that works or does not run.
     *
     * @return Option<AgentWaitData>
     */
    public function wait(): Option
    {
        if ($this->status->isNot(StartStepStatus::Running)) {
            return new None();
        }

        return match ($this->step) {
            StartStep::WaitForPlace => new Some(AgentWaitData::for(AgentWaitReason::Place)),
            StartStep::WaitForFolder => new Some($this->folderWait()),
            StartStep::WaitForMachine => new Some($this->machineWait()),
            StartStep::WaitForProvider => $this->providerWait->orElse(new Some(self::silentWait())),
            StartStep::CopyProject,
            StartStep::BuildImage,
            StartStep::MakeContainer,
            StartStep::StartDriver,
            StartStep::ReadPrompt => new None(),
        };
    }

    /**
     * The wait for a provider that did not answer yet and is not known by name here.
     */
    private static function silentWait(): AgentWaitData
    {
        $provider = new Some(__('agents.waits.its_provider'));

        return AgentWaitData::for(AgentWaitReason::ProviderSilent, $provider);
    }

    /**
     * The wait for the folder, with who works there when that is known.
     */
    private function folderWait(): AgentWaitData
    {
        $name = $this->holderName->getOrCall(static fn (): string => __('agents.waits.the_folder'));

        return AgentWaitData::for(AgentWaitReason::Folder, new Some($name));
    }

    /**
     * The wait for the machine the agent starts on, by the name its user gave it.
     */
    private function machineWait(): AgentWaitData
    {
        return AgentWaitData::for(AgentWaitReason::Machine, new Some(self::machineAmong([$this])));
    }

    /**
     * What the agent waits for at the last of the steps that waits, or for its start when none of them began; none while
     * the start goes on.
     *
     * @param  list<self>  $steps
     * @return Option<AgentWaitData>
     */
    public static function waitAmong(array $steps): Option
    {
        $isToBegin = array_all($steps, static fn (self $step): bool => $step->status->is(StartStepStatus::Waiting));

        if ($isToBegin && $steps !== []) {
            return new Some(AgentWaitData::for(AgentWaitReason::ToBegin));
        }

        $waits = array_merge(...array_map(static fn (self $step): array => [...$step->wait()], $steps));

        return Option::fromValue(array_last($waits));
    }

    /**
     * Whether the agent runs by now and reads its prompt.
     */
    public function isReadingPrompt(): bool
    {
        return $this->isRunningAt(StartStep::ReadPrompt);
    }

    /**
     * Whether it is this step, and runs now.
     */
    public function isRunningAt(StartStep $step): bool
    {
        return $this->step->is($step) && $this->status->is(StartStepStatus::Running);
    }

    /**
     * What the start is doing now or the step at which it failed.
     *
     * @param  AgentStartStatus  $status
     * @param  list<self>  $steps
     * @return string
     */
    public static function lineOf(AgentStartStatus $status, array $steps): string
    {
        if ($status->is(AgentStartStatus::Finished)) {
            return __('agents.starts.ready');
        }

        if ($status->is(AgentStartStatus::Abandoned)) {
            return __('agents.starts.abandoned');
        }

        $step = self::stepOf($status, $steps);

        if ($status->is(AgentStartStatus::Failed)) {
            return __("agents.starts.failed.{$step->value}");
        }

        $machine = self::machineAmong($steps);

        return self::waitAmong($steps)
            ->map(static fn (AgentWaitData $wait): string => $wait->line)
            ->getOrCall(static fn (): string => __("agents.starts.doing.{$step->value}", ['machine' => $machine]));
    }

    /**
     * What the user calls the machine the start waits for, as a sentence names it.
     *
     * @param  list<self>  $steps
     * @return string
     */
    public static function machineAmong(array $steps): string
    {
        $waiting = array_find($steps, static fn (self $progress): bool => $progress->step->is(StartStep::WaitForMachine));

        return Option::fromValue($waiting)
            ->flatMap(static fn (self $progress): Option => $progress->holderName)
            ->getOrCall(static fn (): string => __('agents.starts.your_machine'));
    }

    /**
     * The step the start is at or failed at; that of its program while no step says so.
     *
     * @param  AgentStartStatus  $status
     * @param  list<self>  $steps
     * @return StartStep
     */
    public static function stepOf(AgentStartStatus $status, array $steps): StartStep
    {
        $stepStatus = $status->is(AgentStartStatus::Failed) ? StartStepStatus::Failed : StartStepStatus::Running;
        $matching = array_filter($steps, static fn (self $step): bool => $step->status->is($stepStatus));

        return array_last($matching)->step ?? StartStep::StartDriver;
    }
}
