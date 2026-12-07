<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\TestCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

abstract class HandlerStyleTestCase extends TestCase
{
    protected const string FIXTURE = 'tests/Fixtures/HandlerStyles';

    protected const string RULE = '';

    /**
     * @var array<string, int>
     */
    protected const array FINDINGS = [];

    public function test_the_fixture_names_the_findings_for_this_rule(): void
    {
        $counts = HandlerStyleFindings::in([base_path(self::FIXTURE)]);

        $this->assertSame(static::FINDINGS, $counts[static::RULE] ?? []);
    }

    #[TimeLimit(seconds: 30, reason: 'Reads every application and domain handler through the scan cache.')]
    public function test_the_handler_findings_match_the_baseline(): void
    {
        $counts = HandlerStyleFindings::in([app_path(), ...DomainFileReader::domainCode()]);
        $found = $counts[static::RULE] ?? [];
        $allowed = self::baselineAt($this->baseline());

        $this->assertNoResults(array_filter(
            $found,
            static fn (int $count, string $subject) => $count > ($allowed[$subject] ?? 0),
            ARRAY_FILTER_USE_BOTH,
        ));
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $this->assertBaselineOnlyShrinks($this->baseline(), 'Fix new handler findings where they occur.');
    }

    private function baseline(): string
    {
        return 'tests/Architecture/Support/'.static::RULE.'-baseline.json';
    }
}
