<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Projects;

use Symfony\Component\Process\Process;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\TestCase;

/**
 * The card the folder line draws (resources/host-scripts/lib/terminal-ui.sh), run for real: on a terminal it clears
 * the whole screen and sits in its middle both ways; without one it prints plainly and clears nothing.
 */
#[OverTheWire]
final class TerminalCardScriptTest extends TestCase
{
    private const string LIBRARY = 'resources/host-scripts/lib/terminal-ui.sh';

    private const string CLEAR = "\033[2J\033[H";

    private const int RECORDS = 30;

    private const int COLUMNS = 100;

    /**
     * The card's width on a terminal wide enough for it, as the library draws it.
     */
    private const int CARD_WIDTH = 62;

    public function test_on_a_terminal_the_card_clears_the_screen_and_sits_in_its_middle_both_ways(): void
    {
        $card = $this->plainCard();
        $cardHeight = substr_count($card, "\n");

        $screen = $this->cardOnTerminal();

        $this->assertStringStartsWith(self::CLEAR, $screen);
        $lines = explode("\n", substr($screen, strlen(self::CLEAR)));
        $top = array_search(true, array_map($this->isBorder(...), $lines), true);
        $this->assertSame(intdiv(self::RECORDS - $cardHeight, 2), $top);
        $margin = strlen($lines[$top]) - strlen(ltrim($lines[$top]));
        $this->assertSame(intdiv(self::COLUMNS - self::CARD_WIDTH, 2), $margin);
    }

    public function test_without_a_terminal_the_card_prints_plainly_and_clears_nothing(): void
    {
        $card = $this->plainCard();

        $this->assertStringNotContainsString(self::CLEAR, $card);
        $this->assertTrue($this->isBorder(explode("\n", $card)[0]));
    }

    private function isBorder(string $line): bool
    {
        return str_starts_with(ltrim($line), '+') || str_starts_with(ltrim($line), '╭');
    }

    private function plainCard(): string
    {
        $process = new Process(['sh', '-c', $this->drawing()], base_path(), $this->environment());
        $process->mustRun();

        return $process->getErrorOutput();
    }

    /**
     * The card drawn inside a pseudo terminal of a known size, as the screen receives it.
     */
    private function cardOnTerminal(): string
    {
        $size = sprintf('stty rows %d cols %d', self::RECORDS, self::COLUMNS);
        $command = ['script', '-qec', "{$size}; sh -c '{$this->drawing()}'", '/dev/null'];
        $process = new Process($command, base_path(), $this->environment());
        $process->mustRun();

        return str_replace("\r\n", "\n", $process->getOutput());
    }

    private function drawing(): string
    {
        return '. '.self::LIBRARY.'; draw_terminal_card info Reported Confirm';
    }

    /**
     * @return array<string, string>
     */
    private function environment(): array
    {
        return ['TERM' => 'xterm', 'NO_COLOR' => '1', 'COLUMNS' => (string) self::COLUMNS];
    }
}
