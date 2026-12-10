<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Validators\VariadicIdsValidator;
use Tools\Refactoring\PHP\Tools\VariadicIds;
use Tests\Architecture\TestCase;

final class VariadicIdsTest extends TestCase
{
    private const string ADVICE = 'Take ids as array|string ...$ids and flatten them with IdList::flatten: '
        .'php tools/refactor variadic-ids --apply [--in=<folders>]';

    public function test_the_tool_leaves_the_fixtures_with_nothing_to_find(): void
    {
        $found = self::findingsAfterTool(new VariadicIds(), VariadicIdsValidator::class, ['tests/Fixtures/VariadicIds']);

        $this->assertSame([], $found);
    }
}
