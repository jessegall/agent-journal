<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\SupportCodeFaultScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Support holds only reusable code that others use: no subject's seam, no class acting for a subject, no exception
 * away from its source and no trait only one subject uses. A class's own swap point, the interface tests replace it
 * through, lives in that class's Contracts folder.
 */
final class SupportCodeTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/SupportCode';

    private const string FIXTURE_NAMESPACE = 'Tests\\Fixtures\\SupportCode';

    public function test_subject_specific_code_is_refused_and_general_code_passes(): void
    {
        $faults = SupportCodeFaultScan::in(
            base_path(self::FIXTURE.'/Support'),
            self::FIXTURE_NAMESPACE.'\\Support',
            [base_path(self::FIXTURE)],
            [self::FIXTURE_NAMESPACE],
        );
        $named = array_map(fn (string $fault) => explode(':', $fault)[0], $faults);

        $this->assertSame([
            self::FIXTURE_NAMESPACE.'\\Support\\Concerns\\FormatsInvoices',
            self::FIXTURE_NAMESPACE.'\\Support\\Contracts\\Billing',
            self::FIXTURE_NAMESPACE.'\\Support\\InvoiceListener',
            self::FIXTURE_NAMESPACE.'\\Support\\InvoiceTotals',
        ], $named);
    }

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_support_holds_only_reusable_code(): void
    {
        $faults = SupportCodeFaultScan::in(
            app_path('Support'),
            'App\\Support',
            [app_path(), ...DomainFileReader::domainCode()],
            ['App', 'Domain'],
        );

        $this->assertNoResults($faults, implode("\n", $faults));
    }
}
