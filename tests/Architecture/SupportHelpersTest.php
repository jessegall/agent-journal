<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\SupportHelperFaults;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Support holds only passive helpers that others use: no subject's seam, no class acting for a subject, no exception
 * away from its helper and no trait only one subject uses. A helper's own swap point, the interface tests replace it
 * through, lives in that helper's Contracts folder.
 */
final class SupportHelpersTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/SupportHelpers';

    private const string FIXTURE_NAMESPACE = 'Tests\\Fixtures\\SupportHelpers';

    public function test_a_seam_a_contract_implementer_an_actor_and_a_one_subject_trait_are_named_and_helpers_pass(): void
    {
        $faults = SupportHelperFaults::in(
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
    public function test_support_holds_only_passive_helpers(): void
    {
        $faults = SupportHelperFaults::in(
            app_path('Support'),
            'App\\Support',
            [app_path(), ...DomainFiles::domainCode()],
            ['App', 'Domain'],
        );

        $this->assertNoResults($faults, implode("\n", $faults));
    }
}
