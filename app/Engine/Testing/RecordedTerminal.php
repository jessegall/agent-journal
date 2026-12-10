<?php

declare(strict_types=1);

namespace App\Engine\Testing;

use App\Engine\Drivers\Contracts\TerminalConnection;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use PHPUnit\Framework\Assert;

/**
 * One launch of a recorded program in its terminal: what is typed must match the next recorded keys in order, and
 * each read gives the next recorded screen bytes until the recording ends with the program's exit. The hook calls
 * recorded after a screen are shown to the hook log when that screen is read.
 */
final class RecordedTerminal implements TerminalConnection
{
    public bool $isClosed = false;

    /**
     * @var list<string>
     */
    private array $keys;

    /**
     * @var list<array{bytes: string, hooks: list<string>}>
     */
    private array $screens;

    /**
     * @param  list<array{direction: string, line: string}>  $entries  each line a JSON string of the bytes
     */
    public function __construct(array $entries, private readonly RecordedHookLog $hookLog = new RecordedHookLog())
    {
        $this->keys = self::bytesOf($entries, 'type');
        $this->screens = self::screensOf($entries);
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

        if ($screen === null) {
            return None::create();
        }

        $this->hookLog->release($screen['hooks']);

        return new Some($screen['bytes']);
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

    /**
     * The recorded screens in order, each with the hook calls recorded after it and before the next screen.
     *
     * @param  list<array{direction: string, line: string}>  $entries
     * @return list<array{bytes: string, hooks: list<string>}>
     */
    private static function screensOf(array $entries): array
    {
        $screens = [];

        foreach ($entries as $entry) {
            if ($entry['direction'] === 'screen') {
                $screens[] = ['bytes' => json_decode($entry['line'], flags: JSON_THROW_ON_ERROR), 'hooks' => []];
            }

            if ($entry['direction'] === 'hook' && $screens !== []) {
                $screens[array_key_last($screens)]['hooks'][] = $entry['line'];
            }
        }

        return $screens;
    }
}
