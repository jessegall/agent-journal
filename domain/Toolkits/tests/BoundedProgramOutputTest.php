<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use Domain\Toolkits\Dto\BoundedProgramOutput;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BoundedProgramOutput::class)]
final class BoundedProgramOutputTest extends EngineTestCase
{
    public function test_a_short_output_stays_whole_without_its_colours(): void
    {
        $output = BoundedProgramOutput::endOf("\e[32mripgrep\e[0m 14\x00\n", 1000);

        $this->assertSame('ripgrep 14', $output->tail->get());
        $this->assertSame(0, $output->droppedLines);
    }

    public function test_only_the_last_hundred_lines_are_kept_and_the_others_counted(): void
    {
        $lines = implode("\n", range(1, 130));

        $output = BoundedProgramOutput::endOf($lines, 1000);

        $this->assertStringStartsWith("31\n", $output->tail->get());
        $this->assertStringEndsWith("\n130", $output->tail->get());
        $this->assertSame(30, $output->droppedLines);
        $this->assertSame(strlen($lines) - strlen($output->tail->get()), $output->droppedBytes);
    }

    public function test_one_endless_line_is_cut_at_the_bytes_left_and_at_a_whole_character(): void
    {
        $output = BoundedProgramOutput::endOf(str_repeat('é', 50), 11);

        $this->assertSame(str_repeat('é', 5), $output->tail->get());
        $this->assertSame(90, $output->droppedBytes);
        $this->assertSame(0, $output->droppedLines);
    }
}
