<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\SupportCodeValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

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
        $validator = new SupportCodeValidator(
            self::FIXTURE.'/Support',
            self::FIXTURE_NAMESPACE.'\\Support',
            [self::FIXTURE_NAMESPACE],
        );
        $facts = ArchitectureTester::findingsByFile($validator, [base_path(self::FIXTURE)]);
        $named = array_map(fn (string $fault) => explode(':', $fault)[0], $validator->validate($facts));

        $this->assertSame([
            self::FIXTURE_NAMESPACE.'\\Support\\Concerns\\FormatsInvoices',
            self::FIXTURE_NAMESPACE.'\\Support\\Contracts\\Billing',
            self::FIXTURE_NAMESPACE.'\\Support\\InvoiceListener',
            self::FIXTURE_NAMESPACE.'\\Support\\InvoiceTotal',
        ], $named);
    }

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_support_holds_only_reusable_code(): void
    {
        $faults = ArchitectureTester::findingsOf(SupportCodeValidator::class);

        $this->assertNoResults($faults, implode("\n", $faults));
    }
}
