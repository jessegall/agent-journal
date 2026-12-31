<?php

declare(strict_types=1);

namespace Tests\Engine\Triggers;

use App\Engine\Triggers\BeforeMcpTool;
use App\Engine\Triggers\Data\BeforeMcpToolConditionData;
use App\Engine\Triggers\TriggerConditionFactory;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BeforeMcpTool::class)]
final class BeforeMcpToolTest extends EngineTestCase
{
    public function test_only_that_tool_of_that_server_is_held(): void
    {
        [$rule] = new BeforeMcpTool()->rules(new BeforeMcpToolConditionData('notes', 'find'), 'Read first');

        $this->assertSame(['mcp__notes__find'], $rule->condition->driverTools);
    }

    public function test_the_journals_own_server_is_no_outside_server(): void
    {
        $this->expectException(ValidationException::class);

        $this->app->make(TriggerConditionFactory::class)->checkedRow(
            [
                'key' => 'mcp.before',
                'server' => 'journal',
                'tool' => 'tasks_create',
            ],
            $this->actor(),
        );
    }
}
