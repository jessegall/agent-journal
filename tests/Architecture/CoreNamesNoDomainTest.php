<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ToolFileScan;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Core never names a domain, read as text, anywhere in its code, config, routes, migrations, frontend or test support;
 * only the composition files that install the domains may. It covers what DomainBoundaryTest's class scan cannot see;
 * tools/refactoring/core-domain-text.php lists every mention.
 */
final class CoreNamesNoDomainTest extends TestCase
{
    private const string HOW_TO_FIX = 'Core reaches a domain only through what it exports: ';

    private const string FIXTURE = 'tests/Fixtures/CoreDomainText';

    #[TimeLimit(seconds: 10, reason: 'It scans PHP and frontend references across the whole application.')]
    public function test_core_names_no_domain(): void
    {
        $output = $this->checkOutput(base_path());

        $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
    }

    public function test_a_domain_name_is_reported_in_core_and_its_relation_api_and_skipped_in_composition_and_generated_caches(): void
    {
        preg_match_all('/^(\S+):(\d+)\t/m', $this->checkOutput(base_path(self::FIXTURE)), $found, PREG_SET_ORDER);

        $this->assertSame(
            [
                'app/Records/Models/Concerns/Api/RecordThingsApi.php:7',
                'app/Support/ConversationItem.php:7',
                'app/Support/ConversationItem.php:8',
                'app/Support/ConversationItem.php:10',
                'app/Support/ConversationItem.php:12',
                'app/Support/DomainReference.php:8',
                'config/external.php:6',
                'resources/js/pages/DomainRecord.ts:2',
                'tests/Support/DomainFixtureCall.php:6',
            ],
            array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found),
        );
    }

    private function checkOutput(string $root): string
    {
        ToolFileScan::load('core-domain-text.php');
        $context = ['domains' => installedDomains($root)];
        $files = array_map(fn (string $file) => substr($file, strlen(base_path()) + 1), coreFiles($root));
        $scan = ToolFileScan::text('core-domain-text.php', 'coreDomainFaultsIn', $context);
        $faults = self::faultLines(self::scannedFindings($scan, $files));
        $rootFolder = substr($root, strlen(base_path()) + 1);

        return $rootFolder === '' ? $faults : str_replace("{$rootFolder}/", '', $faults);
    }
}
