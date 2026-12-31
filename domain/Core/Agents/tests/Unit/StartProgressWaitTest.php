<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Unit;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\Some;
use Domain\Core\Agents\Data\AgentWaitData;
use Domain\Core\Agents\Data\StartProgressData;
use Domain\Core\Agents\Dto\StartObservation;
use Domain\Core\Agents\Enums\AgentWaitReason;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * No start of an agent stands still without its reason and what happens next, whichever step it is at.
 */
#[TestSubject(StartProgressData::class)]
final class StartProgressWaitTest extends EngineTestCase
{
    /**
     * The steps in which something is done for the agent. Every other step waits, so it has to say what for.
     */
    private const array WORKING = [
        StartStep::CopyProject,
        StartStep::BuildImage,
        StartStep::MakeContainer,
        StartStep::StartDriver,
        StartStep::ReadPrompt,
    ];

    #[DataProvider('waitingSteps')]
    public function test_a_waiting_step_gives_its_reason(StartStep $step): void
    {
        $steps = StartObservation::running([$step])->stepsAfter([]);

        $this->assertGivesReason($steps);
    }

    public function test_a_start_without_a_running_step_gives_its_reason(): void
    {
        $steps = StartObservation::expected()->stepsAfter([]);

        $this->assertGivesReason($steps);
    }

    public function test_every_reason_has_words(): void
    {
        foreach (AgentWaitReason::cases() as $reason) {
            $line = AgentWaitData::for($reason, new Some('Codex'))->line;

            $this->assertNotSame('', $line);
            $this->assertStringNotContainsString('agents.waits', $line, "{$reason->value} has no words.");
        }
    }

    /**
     * Every step in which nothing is done for the agent.
     *
     * @return iterable<string, array{StartStep}>
     */
    public static function waitingSteps(): iterable
    {
        foreach (StartStep::cases() as $step) {
            if (! in_array($step, self::WORKING, true)) {
                yield $step->value => [$step];
            }
        }
    }

    /**
     * The start names a reason, and says it in words.
     *
     * @param  list<StartProgressData>  $steps
     */
    private function assertGivesReason(array $steps): void
    {
        $wait = StartProgressData::waitAmong($steps);

        $this->assertTrue($wait->isDefined(), 'The start stands still without a reason.');
        $this->assertNotSame('', $wait->get()->line);
    }
}
