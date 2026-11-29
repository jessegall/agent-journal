<?php

declare(strict_types=1);

namespace Tests\Unit\Problems;

use App\Problems\Values\ProblemText;
use Tests\TestCase;

/**
 * A name a host or a faulty producer gives is shown and sent safe: one line, no address, no secret-like run, and no
 * longer than a name may be (story 'A faulty producer emits secret-like or oversized evidence').
 */
final class ProblemTextTest extends TestCase
{
    public function test_a_plain_name_is_kept(): void
    {
        $this->assertSame('mac-1.home', ProblemText::name('mac-1.home'));
    }

    public function test_an_address_a_token_and_line_breaks_are_taken_out(): void
    {
        $name = ProblemText::name("mac\nhttps://journal.home/install/7f3c?ticket=x a1b2c3d4e5f6g7h8i9j0k1l2m3n4");

        $this->assertStringStartsWith('mac', $name);
        $this->assertStringNotContainsString('https', $name);
        $this->assertStringNotContainsString('a1b2c3d4e5f6', $name);
        $this->assertStringNotContainsString("\n", $name);
    }

    public function test_an_oversized_name_is_cut(): void
    {
        $name = ProblemText::name(str_repeat('host ', 40));

        $this->assertSame(ProblemText::NAME_MAXIMUM, mb_strwidth($name));
        $this->assertStringEndsWith('…', $name);
    }
}
