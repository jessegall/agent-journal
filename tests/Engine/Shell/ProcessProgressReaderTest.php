<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Shell\Progress\ProcessProgressReader;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProcessProgressReader::class)]
final class ProcessProgressReaderTest extends EngineTestCase
{
    #[TestWith(["\e]9;4;1;45\e\\", 45])]
    #[TestWith(["[12/340] CC a.o\n[170/340] CC b.o\n", 50])]
    #[TestWith(["reads\n\e]9;4;1;12\x07\e]9;4;1;45\x07", 45])]
    #[TestWith(["  0/88 [>---]   0%\r 12/88 [###>---]  13%", 13])]
    #[TestWith(["#7 [3/12] RUN go build\n#8 [6/12] RUN go test\n", 50])]
    #[TestWith([".....   61 / 1079 (  5%)\n.....  122 / 1079 ( 11%)\n...", 11])]
    #[TestWith(["tests/test_a.py ....  [ 12%]\ntests/test_b.py ....  [ 48%]\n", 48])]
    #[TestWith(["[ 25%] Building CXX object a.o\n[ 50%] Building CXX object b.o\n", 50])]
    #[TestWith(["<==-----------> 18% EXECUTING [2s]\r<=====--------> 41% EXECUTING [9s]", 41])]
    public function test_it_reads_how_far_a_command_is_in_the_way_of_each_tool(string $output, int $percentage): void
    {
        $this->assertSame([$percentage, 1], self::readingOf($output));
    }

    #[TestWith([''])]
    #[TestWith(["\e]9;4;3;0\x07"])]
    #[TestWith(["Saved 40% of the space\n"])]
    #[TestWith(["\e]9;4;1;45\x07\e]9;4;0;0\x07"])]
    #[TestWith(["Coverage: 87%\nAll files | 87%\n"])]
    #[TestWith(["Server started on 24/12\nReady\n"])]
    public function test_a_number_that_does_not_rise_or_a_bar_that_is_gone_says_nothing(string $output): void
    {
        $this->assertTrue(new ProcessProgressReader()->progressIn($output)->isEmpty());
    }

    public function test_a_command_that_starts_again_is_on_its_next_step(): void
    {
        $this->assertSame([20, 2], self::readingOf("[ 50%] a\n[100%] b\n[ 10%] c\n[ 20%] d\n"));
        $this->assertSame([10, 2], self::readingOf("\e]9;4;1;45\x07\e]9;4;1;10\x07"));
    }

    public function test_a_line_that_came_late_from_work_side_by_side_is_no_next_step(): void
    {
        $this->assertSame([50, 1], self::readingOf("#7 [4/12] RUN a\n#8 [6/12] RUN b\n#7 [5/12] RUN c\n"));
    }

    public function test_a_program_says_it_waits_and_that_its_work_goes_on(): void
    {
        $reader = new ProcessProgressReader();

        $this->assertTrue($reader->waitIn("queued\n\e]9;4;4\x07")->get());
        $this->assertFalse($reader->waitIn("\e]9;4;4\x07\e]9;4;0\x07")->get());
        $this->assertFalse($reader->waitIn("\e]9;4;4;40\x07")->get(), 'With a percentage the bar pauses.');
        $this->assertTrue($reader->waitIn('just output')->isEmpty());
    }

    public function test_sequences_without_a_percentage_leave_the_lines_to_be_read_from_the_start_of_the_work(): void
    {
        $waiting = "\e]9;4;4\x07waiting 1/5\nwaiting 2/5\n";
        $work = "\e]9;4;0\x07.....   61 / 1079 (  5%)\n.....  122 / 1079 ( 11%)\n";

        $this->assertSame([11, 1], self::readingOf($waiting.$work));
        $this->assertTrue(new ProcessProgressReader()->progressIn($waiting)->isEmpty());
        $this->assertSame([11, 1], self::readingOf($waiting.$work.$waiting));
    }

    public function test_who_reads_the_output_sees_no_sequence(): void
    {
        $this->assertSame('judges done', new ProcessProgressReader()->withoutSequences("judges \e]9;4;1;45\x07done"));

        $printed = "Reading\n\e]9;4;1;10\x07\n\e]9;4;1;20\x07\e]9;4;1;30\x07\n\nJudging\n";

        $this->assertSame("Reading\n\nJudging\n", new ProcessProgressReader()->withoutSequences($printed));
    }

    /**
     * The percentage and the step read from the output.
     *
     * @param  string  $output
     * @return array{int, int}
     */
    private static function readingOf(string $output): array
    {
        $progress = new ProcessProgressReader()->progressIn($output)->get();

        return [$progress->percentage, $progress->step];
    }
}
