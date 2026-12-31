<?php

declare(strict_types=1);

namespace Tests\Engine\Triggers;

use App\Engine\Triggers\BeforeJournalTool;
use App\Engine\Triggers\Data\BeforeJournalToolConditionData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BeforeJournalTool::class)]
final class BeforeJournalToolTest extends EngineTestCase
{
    public function test_the_named_tool_is_refused_with_the_reason(): void
    {
        [$rule] = new BeforeJournalTool()->rules(new BeforeJournalToolConditionData('tasks_create'), 'Read first');

        $this->assertSame(['tasks_create'], $rule->condition->journalTools);
        $this->assertSame('Read first', $rule->text->get());
    }
}
