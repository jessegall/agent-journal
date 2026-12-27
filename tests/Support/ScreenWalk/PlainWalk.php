<?php

declare(strict_types=1);

namespace Tests\Support\ScreenWalk;

use RuntimeException;
use Tests\Support\Terminal\TerminalSession;

/**
 * Walks a script on a terminal that draws no screens: it reads the lines the script writes and types an answer under
 * them.
 */
final class PlainWalk
{
    private const int WIDTH = 140;

    private const int HEIGHT = 45;

    /**
     * How long the user waits for a line before calling the walk stuck.
     */
    private const float PATIENCE_SECONDS = 20.0;

    private const int LOOK_MICROSECONDS = 50_000;

    private readonly TerminalSession $session;

    /**
     * How much of what the script wrote the user has answered.
     */
    private int $answeredLength = 0;

    public function __construct(private readonly TouredMachine $machine)
    {
        $environment = [...$machine->environment(), 'TERM' => 'dumb'];

        $this->session = new TerminalSession($machine->command(), $environment, self::WIDTH, self::HEIGHT);
    }

    /**
     * Waits until the script writes the text after the last answer.
     */
    public function waitFor(string $text): self
    {
        $this->placeOf('/'.preg_quote($text, '/').'/');

        return $this;
    }

    /**
     * Waits until the script wrote so many lines that start with the text after the last answer.
     */
    public function waitForLines(string $start, int $count): self
    {
        $line = '^'.preg_quote($start, '/').'([^\n]+)\n';

        $this->placeOf('/'.implode('(?:.*?)', array_fill(0, $count, $line)).'/ms');

        return $this;
    }

    /**
     * Waits for the text and types the answer under it.
     */
    public function answer(string $text, string $answer = ''): self
    {
        $this->waitFor($text);

        return $this->type($answer);
    }

    /**
     * Types the number the choice stands under.
     */
    public function choose(string $label): self
    {
        $number = $this->placeOf('/^(\d+)\. '.preg_quote($label, '/').'.*?^> /ms')[1];

        return $this->type($number);
    }

    /**
     * Presses Enter under each line with the text until the script writes the other text.
     */
    public function pressEnterUntil(string $text, string $question): self
    {
        $pattern = '/(?<text>'.preg_quote($text, '/').')|'.preg_quote($question, '/').'/';

        while (($this->placeOf($pattern)['text'] ?? '') === '') {
            $this->type('');
        }

        return $this;
    }

    /**
     * How many times the script wrote the text.
     */
    public function countOf(string $text): int
    {
        return substr_count($this->written(), $text);
    }

    /**
     * Everything the script wrote so far.
     */
    public function written(): string
    {
        return str_replace("\r", '', ScreenReader::withoutEscapeCodes($this->session->transcript()));
    }

    /**
     * Waits until the script ends, and gives its exit code.
     */
    public function end(): int
    {
        $deadline = microtime(true) + self::PATIENCE_SECONDS;

        while (! $this->session->hasEnded() && microtime(true) < $deadline) {
            $this->look();
        }

        return $this->session->waitForExit(ScreenReader::PATIENCE_SECONDS);
    }

    /**
     * Stops the script when it still runs, and removes its machine.
     */
    public function close(): void
    {
        $this->session->close();
        $this->machine->dispose();
    }

    /**
     * Types the answer and Enter; what was written before it is read.
     */
    private function type(string $answer): self
    {
        $this->answeredLength = strlen($this->written());

        if ($answer !== '') {
            $this->session->press($answer);
        }

        $this->session->press('enter');

        return $this;
    }

    /**
     * What the pattern finds in the lines written after the last answer, once it stands there.
     *
     * @param  string  $pattern
     * @return array<array-key, string>
     */
    private function placeOf(string $pattern): array
    {
        $deadline = microtime(true) + self::PATIENCE_SECONDS;

        while (microtime(true) < $deadline) {
            if (preg_match($pattern, substr($this->written(), $this->answeredLength), $found) === 1) {
                return $found;
            }

            $this->look();
        }

        throw new RuntimeException("The script did not write {$pattern}:\n{$this->written()}");
    }

    /**
     * Lets the machine do what waits on it, and looks away for a moment.
     */
    private function look(): void
    {
        $this->machine->attend();

        usleep(self::LOOK_MICROSECONDS);
    }
}
