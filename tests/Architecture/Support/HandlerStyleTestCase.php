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
        $counts = HandlerStyleReport::in([base_path(self::FIXTURE)]);

        $this->assertSame(static::FINDINGS, $counts[static::RULE] ?? []);
    }

    #[TimeLimit(seconds: 30, reason: 'Reads every application and domain handler through the scan cache.')]
    public function test_no_handler_breaks_the_rule(): void
    {
        $counts = HandlerStyleReport::in([app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($counts[static::RULE] ?? []);
    }
}
