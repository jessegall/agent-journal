<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use Tests\Support\AffectedTests\ChangedProofs;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A change in the code rules has those rules prove themselves, never all of them.
 *
 * @internal
 */
#[TestSubject(ChangedProofs::class)]
final class ChangedProofsTest extends EngineTestCase
{
    public function test_a_changed_rule_proves_itself_alone(): void
    {
        $proofs = ChangedProofs::of([
            'tests/Architecture/Validators/Domains/DeadCodeValidator.php',
            'app/Models/User.php',
        ]);

        $this->assertSame(['DeadCodeValidator'], $proofs->names);
        $this->assertMatchesRegularExpression(
            "/none{$proofs->filterPart()}/",
            'ArchitectureTest::test_the_rule_proves_itself with data set "DeadCodeValidator"',
        );
    }

    public function test_code_all_rules_share_takes_some_of_them_with_the_changed_rule_first(): void
    {
        $proofs = ChangedProofs::of([
            'tests/Architecture/Support/NodeIndex.php',
            'tests/Architecture/Validators/Domains/DeadCodeValidator.php',
        ]);

        $this->assertSame(ChangedProofs::MOST, $proofs->count());
        $this->assertSame('DeadCodeValidator', $proofs->names[0]);
        $this->assertSame($proofs->names, array_unique($proofs->names));
    }

    public function test_any_other_change_has_no_proof(): void
    {
        $proofs = ChangedProofs::of(['app/Models/User.php']);

        $this->assertSame(0, $proofs->count());
        $this->assertSame('', $proofs->filterPart());
    }

    public function test_a_fact_scan_has_no_standalone_proof(): void
    {
        $proofs = ChangedProofs::of(['tests/Architecture/Validators/Models/RawRecordAccess.php']);

        $this->assertSame(0, $proofs->count());
        $this->assertSame('', $proofs->filterPart());
    }
}
