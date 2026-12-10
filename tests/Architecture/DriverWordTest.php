<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\DriverWordValidator;
use Tests\Architecture\Validators\WordLineValidator;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Claude Code, Codex and the like are drivers, so no name or text calls one a program. Program keeps its own meaning
 * only where it is an operating-system executable: the command classifier (Processes and Shell) and its classifications
 * of unknown programs, the sharing gateways' binaries, a shell segment's program and the sign-in executable.
 */
#[TimeLimit(seconds: 15, reason: 'It reads every line of the code it judges.')]
final class DriverWordTest extends TestCase
{
    public function test_no_code_calls_a_driver_a_program(): void
    {
        $found = ArchitectureTester::findingsOf(DriverWordValidator::class);

        $this->assertNoResults($found, ArchitectureTester::messageOf(DriverWordValidator::class));
    }

    public function test_the_driver_scan_keeps_flagging_words_beside_terminal_variables(): void
    {
        $terminal = 'TERM_PROGRAM|TERM_PROGRAM_VERSION';
        $this->assertDoesNotMatchRegularExpression(WordLineValidator::DRIVER_WORDS, $terminal);
        $this->assertMatchesRegularExpression(WordLineValidator::DRIVER_WORDS, 'TERM_PROGRAM|driver_program');
        $this->assertMatchesRegularExpression(WordLineValidator::DRIVER_WORDS, 'TERM_PROGRAM_DRIVER');
    }
}
