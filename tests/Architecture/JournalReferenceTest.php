<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\JournalReferenceValidator;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A comment, a string or a guideline says its reason in plain words: it never points at this project's own rules,
 * tasks, documents, plans, messages or owner decisions by number, which someone else opening the code does not have.
 */
#[TimeLimit(seconds: 20, reason: 'It reads every source file of the project.')]
final class JournalReferenceTest extends TestCase
{
    public function test_no_comment_points_at_a_journal_record(): void
    {
        $this->assertNoResults(ArchitectureTester::findingsOf(JournalReferenceValidator::class));
    }

    public function test_a_comment_naming_a_rule_and_a_string_naming_an_owner_decision_are_pointed_out_and_an_example_record_is_not(): void
    {
        $path = 'tests/Fixtures/JournalReferences/ReferringComment.php';
        $found = ArchitectureTester::findings(JournalReferenceValidator::class, [base_path($path)]);

        $this->assertSame([$path.':8', $path.':12'], $found);
    }
}
