<?php

declare(strict_types=1);

namespace Tests\Engine\Triggers;

use App\Engine\Options\Some;
use App\Engine\Triggers\BeforeCommand;
use App\Engine\Triggers\Data\BeforeCommandConditionData;
use App\Engine\Triggers\Data\BeforeJournalToolConditionData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BeforeCommand::class)]
final class BeforeCommandTest extends EngineTestCase
{
    public function test_the_named_command_is_refused_with_the_reason(): void
    {
        $condition = new BeforeCommandConditionData('git', ['push'], new Some('--force'));

        [$rule] = new BeforeCommand()->rules($condition, 'Read first');

        $this->assertSame('git', $rule->refusedCommands[0]->program);
        $this->assertSame(['push'], $rule->refusedCommands[0]->words);
        $this->assertSame('Read first', $rule->refusedCommands[0]->reason);
        $this->assertSame('--force', $rule->refusedCommands[0]->option->get());
    }

    public function test_a_condition_of_another_trigger_gives_no_rule(): void
    {
        $this->assertSame([], new BeforeCommand()->rules(new BeforeJournalToolConditionData('tasks_create'), 'Read'));
    }
}
