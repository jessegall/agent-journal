<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Data\UsedMemoryData;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UsedMemoryData::class)]
final class UsedMemoryDataTest extends EngineTestCase
{
    public function test_it_reads_what_a_machine_reports_and_writes_the_same(): void
    {
        $memory = UsedMemoryData::fromReport("2048 yes\n")->get();

        $this->assertSame(2 * 1024 ** 2, $memory->bytes);
        $this->assertTrue($memory->isIncomplete);
        $this->assertSame('2048 yes', $memory->toReport());
        $this->assertFalse(UsedMemoryData::fromReport('1 no')->get()->isIncomplete);
    }

    #[TestWith([''])]
    #[TestWith(['0 no'])]
    #[TestWith(['much no'])]
    #[TestWith(['2048'])]
    #[TestWith(['99999999999999999999 no'])]
    public function test_a_report_that_says_nothing_gives_nothing(string $report): void
    {
        $this->assertTrue(UsedMemoryData::fromReport($report)->isEmpty());
    }
}
