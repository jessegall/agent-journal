<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Commands;

use Domain\Sequences\Commands\DefineSequence\DefineSequenceCommand;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Events\SequenceDefined;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A user defines a sequence: it keeps its name and steps at its first version and says it was defined; a sequence of
 * one project is missing under another, and a Global one, as the seeded sequence is, shows under every project.
 */
#[TestsCommand(DefineSequenceCommand::class)]
final class DefineSequenceTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_defined_sequence_keeps_its_steps_at_its_first_version_and_says_so(): void
    {
        Event::fake([SequenceDefined::class]);
        $this->journal->owner();

        $sequenceId = $this->journal->run(
            new DefineSequenceCommand('Release', [self::step('tests')], TestProjectFactory::localOwner()->key()),
        )->get();

        $sequence = Sequence::query()->findOrFail($sequenceId->id);

        $this->assertSame(['Release', 1], [$sequence->name, $sequence->version]);

        $this->assertEquals([SequenceStepData::from(self::step('tests'))->toArray()], $sequence->steps->toArray());

        Event::assertDispatched(
            SequenceDefined::class,
            fn (SequenceDefined $event) => $event->sequenceId === $sequenceId->id,
        );
    }

    public function test_a_sequence_of_one_project_is_missing_under_another(): void
    {
        $this->journal->owner()->project('A')->project('B');
        $projectA = $this->journal->projectCalled('A');

        $sequenceId = $this->journal->run(new DefineSequenceCommand('Release', [self::step('tests')], $projectA->id))->get()->id;

        $this->journal->selectProject('B');
        $sequence = Sequence::query()->whereKey($sequenceId)->exists();
        $this->assertFalse($sequence);
        $this->journal->selectProject('A');
        $this->assertSame($projectA->id, Sequence::query()->findOrFail($sequenceId)->project_id);
    }

    private static function step(string $id): SequenceStepData
    {
        return SequenceStepData::from(['id' => $id, 'title' => ucfirst($id), 'runsWhen' => 'held', 'doneWhen' => 'green']);
    }
}
