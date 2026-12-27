<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Machine\MachineShares;
use App\Http\Support\SizeWords;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SizeWords::class)]
final class SizeWordsTest extends EngineTestCase
{
    #[TestWith([0, '0'])]
    #[TestWith([1, '1'])]
    #[TestWith([332 * 1024 ** 2, '332'])]
    public function test_less_than_a_gigabyte_is_said_in_whole_megabytes(int $bytes, string $amount): void
    {
        $this->assertSame(__('core.size_words.megabytes', ['amount' => $amount]), SizeWords::of($bytes));
    }

    public function test_a_gigabyte_and_more_has_one_decimal(): void
    {
        $bytes = (int) (1.84 * MachineShares::GIGABYTE);

        $this->assertSame(__('core.size_words.gigabytes', ['amount' => '1.8']), SizeWords::of($bytes));
    }
}
