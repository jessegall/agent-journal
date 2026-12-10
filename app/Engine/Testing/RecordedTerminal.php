<?php

declare(strict_types=1);

namespace App\Engine\Testing;

use App\Engine\Drivers\Contracts\TerminalConnection;
use PhpOption\Option;
use PHPUnit\Framework\Assert;

/**
 * One launch of a recorded program in its terminal: what is typed must match the next recorded keys in order, and
 * each read gives the next recorded screen bytes until the recording ends with the program's exit.
 */
final class RecordedTerminal implements TerminalConnection
{
    public bool $isClosed = false;

    /**
     * @var list<string>
     */
    private array $keys;

    /**
     * @var list<string>
     */
    private array $screens;

    /**
     * @param  list<array{direction: string, line: string}>  $entries  each line a JSON string of the bytes
     */
    public function __construct(array $entries)
    {
        $this->keys = self::bytesOf($entries, 'type');
        $this->screens = self::bytesOf($entries, 'screen');
    }

    /**
     * Checks the typed text against the next recorded keys.
     */
    public function type(string $text): void
    {
        $expected = array_shift($this->keys) ?? Assert::fail("The recording expects no more typing, but got {$text}.");

        Assert::assertSame($expected, $text, 'Text was typed that the recording does not hold.');
    }

    public function readScreen(float $seconds): Option
    {
        $screen = array_shift($this->screens);

        return Option::fromValue($screen);
    }

    /**
     * Closes the terminal.
     */
    public function close(): void
    {
        $this->isClosed = true;
    }

    /**
     * The recorded bytes of one direction, in order.
     *
     * @param  list<array{direction: string, line: string}>  $entries
     * @return list<string>
     */
    private static function bytesOf(array $entries, string $direction): array
    {
        $bytes = [];

        foreach ($entries as $entry) {
            if ($entry['direction'] === $direction) {
                $bytes[] = json_decode($entry['line'], flags: JSON_THROW_ON_ERROR);
            }
        }

        return $bytes;
    }
}
