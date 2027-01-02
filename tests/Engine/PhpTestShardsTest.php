<?php

declare(strict_types=1);

namespace Tests\Engine;

use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Parallel\PhpTestShards;

#[TestSubject(PhpTestShards::class)]
final class PhpTestShardsTest extends EngineTestCase
{
    public function test_measured_cases_balance_and_a_file_with_a_new_case_has_its_own_part(): void
    {
        $files = [
            'A.php' => ['A::one'],
            'B.php' => ['B::one'],
            'C.php' => ['C::one'],
            'D.php' => ['D::one'],
            'E.php' => ['E::one'],
            'F.php' => ['F::one', 'F::one#new case'],
        ];
        $times = ['A::one' => 12, 'B::one' => 9, 'C::one' => 6, 'D::one' => 3, 'E::one' => 2, 'F::one' => 1];
        $parts = PhpTestShards::plan($files, $times);

        $this->assertSame([
            ['A.php' => $files['A.php']],
            ['B.php' => $files['B.php']],
            ['C.php' => $files['C.php']],
            ['D.php' => $files['D.php'], 'E.php' => $files['E.php']],
            ['F.php' => $files['F.php']],
        ], $parts);
    }

    public function test_the_first_run_divides_all_files_without_timing_history(): void
    {
        $files = [];

        foreach (range(1, PhpTestShards::PARTS) as $part) {
            $files["File{$part}.php"] = ["Test{$part}::one"];
        }

        $parts = PhpTestShards::plan($files, []);

        $this->assertSame($files, array_merge(...$parts));
        $this->assertCount(PhpTestShards::PARTS, array_filter($parts));
    }

    public function test_the_guard_refuses_a_missing_case_even_when_another_ran_twice(): void
    {
        $this->expectException(RuntimeException::class);

        PhpTestShards::assertCases(['A::one', 'B::one'], ['A::one', 'A::one']);
    }
}
