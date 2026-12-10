<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Support\CommandParameterOrder;
use Tools\Refactoring\PHP\Tools\CommandParameters;
use Tests\Architecture\TestCase;

final class CommandParameterOrderTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/CommandParameterOrder/';

    public function test_the_tool_leaves_the_fixtures_with_nothing_to_find(): void
    {
        $found = self::findingsAfterTool(new CommandParameters(), CommandParameterOrder::class, [self::FIXTURES]);

        $this->assertSame([], $found);
    }
}
