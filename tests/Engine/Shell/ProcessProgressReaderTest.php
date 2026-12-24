<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Progress\ProcessProgressReader;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(ProcessProgressReader::class)]
final class ProcessProgressReaderTest extends EngineTestCase
{
    #[TestWith(["reads\n\e]9;4;1;12\x07\e]9;4;1;45\x07", 45])]
    #[TestWith(["\e]9;4;1;45\e\\", 45])]
    #[TestWith(["tests/test_a.py ....  [ 12%]\ntests/test_b.py ....  [ 48%]\n", 48])]
    #[TestWith([".....   61 / 1079 (  5%)\n.....  122 / 1079 ( 11%)\n...", 11])]
    #[TestWith(["  0/88 [>---]   0%\r 12/88 [###>---]  13%", 13])]
    #[TestWith(["[ 25%] Building CXX object a.o\n[ 50%] Building CXX object b.o\n", 50])]
    #[TestWith(["<==-----------> 18% EXECUTING [2s]\r<=====--------> 41% EXECUTING [9s]", 41])]
    #[TestWith(["[12/340] CC a.o\n[170/340] CC b.o\n", 50])]
    #[TestWith(["#7 [3/12] RUN go build\n#8 [6/12] RUN go test\n", 50])]
    public function test_it_reads_how_far_a_command_is_in_the_way_of_each_tool(string $output, int $percentage): void
    {
        $this->assertSame($percentage, new ProcessProgressReader()->percentageOf($output)->getOrElse(-1));
    }

    #[TestWith(["Coverage: 87%\nAll files | 87%\n"])]
    #[TestWith(["Server started on 24/12\nReady\n"])]
    #[TestWith(["Saved 40% of the space\n"])]
    #[TestWith(["\e]9;4;1;45\x07\e]9;4;0;0\x07"])]
    #[TestWith(["\e]9;4;3;0\x07"])]
    #[TestWith([''])]
    public function test_a_number_that_does_not_rise_or_a_bar_that_is_gone_says_nothing(string $output): void
    {
        $this->assertTrue(new ProcessProgressReader()->percentageOf($output)->isEmpty());
    }

    public function test_a_next_step_starts_again_and_who_reads_the_output_sees_no_sequence(): void
    {
        $reader = new ProcessProgressReader();
        $steps = "[ 50%] a\n[100%] b\n[ 10%] c\n[ 20%] d\n";

        $this->assertSame(20, $reader->percentageOf($steps)->get());
        $this->assertSame('judges done', $reader->withoutSequences("judges \e]9;4;1;45\x07done"));
    }
}
