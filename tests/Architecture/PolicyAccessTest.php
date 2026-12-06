<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\AccessNeedleScan;
use Tests\Architecture\Support\PolicyModelScan;
use Tests\Fixtures\PolicyAccess\ArchivePolicy;
use Tests\Fixtures\PolicyAccess\NotebookPolicy;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/** Checks that the authorizer answers access questions and each model has one policy. */
#[TimeLimit(seconds: 15, reason: 'Reads policy declarations and access questions across application code.')]
final class PolicyAccessTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/PolicyAccess';

    public function test_access_questions_go_through_the_authorizer(): void
    {
        $this->assertNoResults($this->accessChecks($this->codeFolders()));
    }

    public function test_a_model_has_one_policy(): void
    {
        $this->assertNoResults($this->repeatedPolicies($this->codeFolders()));
    }

    public function test_the_scan_finds_access_case_needles_and_ignores_other_membership_checks(): void
    {
        $checks = $this->accessChecks([base_path(self::FIXTURES)]);

        $this->assertSame([self::FIXTURES.'/AccessQuestions.php:15', self::FIXTURES.'/AccessQuestions.php:21'], $checks);
    }

    public function test_the_scan_finds_two_policies_for_one_model(): void
    {
        $checks = $this->repeatedPolicies([base_path(self::FIXTURES)]);

        $this->assertSame([ArchivePolicy::class.':'.NotebookPolicy::class], $checks);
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
    private function accessChecks(array $folders): array
    {
        $checks = [];

        foreach (ScanCache::findingsInFolders(new AccessNeedleScan(), $folders) as $path => $lines) {
            foreach ($lines as $line) {
                $checks[] = str_replace(base_path().'/', '', $path).":{$line}";
            }
        }

        return $checks;
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function repeatedPolicies(array $folders): array
    {
        $models = [];
        $checks = [];

        foreach (ScanCache::findingsInFolders(new PolicyModelScan(), $folders) as $policies) {
            foreach ($policies as $policy) {
                $model = $policy['model'];
                $class = $policy['policy'];

                if (isset($models[$model])) {
                    $checks[] = $models[$model].':'.$class;
                }

                $models[$model] = $class;
            }
        }

        return $checks;
    }
}
