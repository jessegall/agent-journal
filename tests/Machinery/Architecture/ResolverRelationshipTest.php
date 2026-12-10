<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Support\ResolverRelationshipScan;
use Tools\Refactoring\PHP\Tools\ResolverConstructors;
use Tests\Architecture\TestCase;

final class ResolverRelationshipTest extends TestCase
{
    public function test_the_tool_leaves_the_fixture_with_nothing_to_find(): void
    {
        $fixture = 'tests/Fixtures/ResolverRelationships';

        $found = self::findingsAfterTool(new ResolverConstructors(), ResolverRelationshipScan::class, [$fixture]);

        $this->assertSame([], $found);
    }
}
