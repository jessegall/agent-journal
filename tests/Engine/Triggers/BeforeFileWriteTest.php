<?php

declare(strict_types=1);

namespace Tests\Engine\Triggers;

use App\Engine\Triggers\BeforeFileWrite;
use App\Engine\Triggers\Data\BeforeFileWriteConditionData;
use App\Engine\Triggers\Data\BeforeJournalToolConditionData;
use App\Engine\Triggers\TriggerConditionFactory;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BeforeFileWrite::class)]
final class BeforeFileWriteTest extends EngineTestCase
{
    public function test_an_ending_counts_with_or_without_its_dot_in_any_capitals(): void
    {
        $condition = new BeforeFileWriteConditionData(['VUE', '.vue', '.Test.TS']);

        [$rule] = new BeforeFileWrite()->rules($condition, 'Read first');

        $this->assertSame(['.vue', '.test.ts'], $rule->condition->pathEndings);
        $this->assertSame('.vue, .test.ts', $condition->summary()->get());
        $this->assertStringContainsString('.vue or .test.ts', $condition->momentPrompt());
    }

    public function test_a_row_with_no_ending_or_a_folder_is_refused(): void
    {
        $factory = $this->app->make(TriggerConditionFactory::class);

        foreach ([[], ['src/vue'], ['*.vue'], ['.']] as $endings) {
            try {
                $factory->checkedRow([
                    'key' => 'file.before',
                    'endings' => $endings,
                ], $this->actor());

                $this->fail('Accepted: '.implode(', ', $endings));
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_condition_of_another_trigger_gives_no_rule(): void
    {
        $this->assertSame([], new BeforeFileWrite()->rules(new BeforeJournalToolConditionData('tasks_create'), 'Read'));
    }
}
