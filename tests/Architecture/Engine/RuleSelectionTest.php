<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use PHPUnit\Framework\TestCase;
use Tests\Architecture\Validators\Architecture\LockFreeValidator;
use Tests\Architecture\Validators\Data\BlankStringValidator;
use Tests\Support\Attributes\TestSubject;

/**
 * Checks which rules a filtered architecture run warms.
 */
#[TestSubject(RuleSelection::class)]
final class RuleSelectionTest extends TestCase
{
    public function test_an_unfiltered_run_selects_every_rule(): void
    {
        $selection = new RuleSelection(new None());

        self::assertTrue($selection->includes(LockFreeValidator::class));
        self::assertTrue($selection->includes(BlankStringValidator::class));
    }

    public function test_a_rule_filter_selects_only_that_rule(): void
    {
        $selection = new RuleSelection(new Some('LockFreeValidator'));

        self::assertTrue($selection->includes(LockFreeValidator::class));
        self::assertFalse($selection->includes(BlankStringValidator::class));
    }

    public function test_a_tool_or_fixture_test_filter_selects_no_project_rule(): void
    {
        foreach (['rename-extension', 'test_the_rule_proves_itself', 'test_the_tool_proves_itself'] as $filter) {
            $selection = new RuleSelection(new Some($filter));

            self::assertFalse($selection->includes(LockFreeValidator::class));
            self::assertFalse($selection->includes(BlankStringValidator::class));
        }
    }
}
