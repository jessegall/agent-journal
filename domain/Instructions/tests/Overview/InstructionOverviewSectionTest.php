<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Publishing\Contracts\PublishedTextReader;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Instructions\Commands\ApproveUserInstruction\ApproveUserInstructionCommand;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Data\CreateUserInstructionData;
use Domain\Instructions\Overview\InstructionOverviewSection;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(InstructionOverviewSection::class)]
final class InstructionOverviewSectionTest extends EngineTestCase
{
    use SeedsAccounts;

    private const string TEXT = 'Always write in English.';

    public function test_an_approved_instruction_reaches_every_agent_whose_text_does_not_hold_it_yet(): void
    {
        $user = $this->actor();
        $writer = $this->agentActor();
        $reader = $this->agentOn($this->codexAccount('Reader'));

        $this->published('What the journal gave before.');

        $data = CreateUserInstructionData::new('', self::TEXT);
        $proposal = $this->asActor($writer, fn () => $this->dispatch(new CreateUserInstructionCommand($data)));

        $this->assertSame([], $this->linesFor($reader));

        $this->asActor($user, fn () => $this->dispatch(new ApproveUserInstructionCommand($proposal->id)));

        foreach ([$writer, $reader] as $agent) {
            $this->assertStringContainsString(self::TEXT, implode("\n", $this->linesFor($agent)));
        }

        $this->published(implode("\n", $this->linesFor($reader)));

        $this->assertSame([], $this->linesFor($reader));
    }

    /**
     * What the section says to the actor.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private function linesFor(Actor $actor): array
    {
        return $this->app->make(InstructionOverviewSection::class)->linesFor($actor);
    }

    /**
     * Gives every agent this text as the one it was given.
     */
    private function published(string $text): void
    {
        $this->app->instance(PublishedTextReader::class, new PublishedText($text));
    }
}
