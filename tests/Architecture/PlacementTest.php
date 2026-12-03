<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ToolCheck;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A free class (Data, Support helpers, exceptions, repositories, queries) lives in the subject that uses it when one subject alone
 * does; tools/refactoring/placement.php --list prints the move lines for the mover.
 */
final class PlacementTest extends TestCase
{
    #[TimeLimit(seconds: 20, reason: 'It parses every class of app in a PHP process of its own.')]
    public function test_every_free_class_lives_where_its_users_meet(): void
    {
        $check = ToolCheck::run([PHP_BINARY, 'tools/refactoring/placement.php']);

        $this->assertNoResults(trim($check->output()), 'Move each with php tools/refactoring/placement.php --list: ');
    }

    public function test_a_value_one_other_subject_alone_uses_is_named_with_its_home(): void
    {
        $check = ToolCheck::run([PHP_BINARY, 'tools/refactoring/placement.php', '--list', 'tests/Fixtures/Placement']);

        $moveLine = implode(' ', ['App\\Processes\\Data\\RunLimit', 'App\\Agents\\Data\\RunLimit']);

        $this->assertStringContainsString($moveLine, $check->output());
    }
}
