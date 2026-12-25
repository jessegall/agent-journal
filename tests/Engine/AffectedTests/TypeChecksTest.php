<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\AffectedTests\TypeChecks;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(TypeChecks::class)]
final class TypeChecksTest extends EngineTestCase
{
    /**
     * @param  list<string>  $files
     * @param  list<string>  $programs
     */
    #[TestWith([['app/Http/Page.php', 'README.md'], ['php']])]
    #[TestWith([['resources/js/pages/Task.vue'], ['node']])]
    #[TestWith([['resources/js/shared/format.ts', 'domain/Tasks/src/Models/Task.php'], ['php', 'node']])]
    #[TestWith([['resources/terminal/end-commands.sh'], []])]
    public function test_a_change_has_only_the_types_checked_it_can_break(array $files, array $programs): void
    {
        $this->assertSame($programs, array_values(array_map(array_first(...), TypeChecks::commandsFor($files))));
    }
}
