<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Validators\Architecture\RawSqlScan;
use Tests\Architecture\Validators\CodeStyle\TernaryReturnValidator;
use Tests\Architecture\Validators\Domains\DomainRequirementValidator;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ScanCache\ScanCache;

/**
 * A change is judged by reading the changed files and no other file of the project.
 */
#[TestSubject(CodeValidatorRegistry::class)]
final class ChangedFileRulesTest extends EngineTestCase
{
    public function test_only_a_rule_that_needs_no_other_file_judges_a_change(): void
    {
        $this->assertTrue(CodeValidatorRegistry::judgesFilesApart(TernaryReturnValidator::class));
        $this->assertFalse(CodeValidatorRegistry::judgesFilesApart(DomainRequirementValidator::class));
        $this->assertFalse(CodeValidatorRegistry::judgesFilesApart(RawSqlScan::class));
    }

    public function test_judging_a_change_parses_its_files_alone(): void
    {
        $changed = [base_path('app/Engine/Domains/Ids.php')];
        $rules = CodeValidatorRegistry::judgingApart($changed);
        $before = ScanCache::parsedFiles();

        foreach ($rules as $rule) {
            CodeValidatorRegistry::findingsIn($rule, $changed);
        }

        $parsed = ScanCache::parsedFiles() - $before;

        $this->assertNotSame([], $rules);
        $this->assertLessThanOrEqual(count($rules) * count($changed), $parsed);
    }
}
