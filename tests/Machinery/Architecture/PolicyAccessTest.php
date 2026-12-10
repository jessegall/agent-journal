<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\AccessNeedleScan;
use Tests\Architecture\Support\PolicyModelScan;
use Tests\Architecture\TestCase;
use Tests\Fixtures\PolicyAccess\ArchivePolicy;
use Tests\Fixtures\PolicyAccess\NotebookPolicy;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/** Checks that the Gate answers access questions and each model has one policy. */
#[TimeLimit(seconds: 15, reason: 'Reads policy declarations and access questions across application code.')]
final class PolicyAccessTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/PolicyAccess';

    public function test_access_questions_go_through_the_gate(): void
    {
        $this->assertNoResults($this->accessValidations($this->codeFolders()));
    }

    public function test_a_model_has_one_policy(): void
    {
        $this->assertNoResults($this->repeatedPolicies($this->codeFolders()));
    }

    public function test_the_scan_finds_access_case_needles_and_ignores_other_membership_validations(): void
    {
        $validations = $this->accessValidations([base_path(self::FIXTURES)]);

        $this->assertSame([self::FIXTURES.'/AccessQuestion.php:15', self::FIXTURES.'/AccessQuestion.php:21'], $validations);
    }

    public function test_the_scan_finds_two_policies_for_one_model(): void
    {
        $validations = $this->repeatedPolicies([base_path(self::FIXTURES)]);

        $this->assertSame([ArchivePolicy::class.':'.NotebookPolicy::class], $validations);
    }

    /** @return list<string> */
    private function codeFolders(): array
    {
        $domains = DomainFileReader::domainCode();

        return [app_path(), ...$domains];
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function accessValidations(array $folders): array
    {
        $validations = [];

        foreach (ArchitectureTester::findingsInFolders(AccessNeedleScan::class, $folders) as $path => $lines) {
            foreach ($lines as $line) {
                $validations[] = str_replace(base_path().'/', '', $path).":{$line}";
            }
        }

        return $validations;
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function repeatedPolicies(array $folders): array
    {
        $models = [];
        $validations = [];

        foreach (ArchitectureTester::findingsInFolders(PolicyModelScan::class, $folders) as $policies) {
            foreach ($policies as $policy) {
                $model = $policy['model'];
                $class = $policy['policy'];

                if (isset($models[$model])) {
                    $validations[] = $models[$model].':'.$class;
                }

                $models[$model] = $class;
            }
        }

        return $validations;
    }
}
