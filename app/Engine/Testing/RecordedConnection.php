<?php

declare(strict_types=1);

namespace App\Engine\Testing;

use App\Engine\Drivers\Contracts\ProgramConnection;
use PhpOption\Option;
use PHPUnit\Framework\Assert;

/**
 * One launch of a recorded program. Input and output arrive at their own pace in a real run, so a line read passes
 * over the recorded input still to come, and each line written must match the next recorded input in order.
 */
final class RecordedConnection implements ProgramConnection
{
    private const string FAKE_PREFIX = 'fake-';

    private const string ZERO_UUID = '/^00000000-0000-4000-8000-\d{12}$/';

    public bool $isClosed = false;

    /**
     * @var list<string>
     */
    private array $inputs;

    /**
     * @var list<string>
     */
    private array $outputs;

    /**
     * @param  list<array{direction: string, line: string}>  $entries
     */
    public function __construct(array $entries)
    {
        $this->inputs = self::linesOf($entries, 'in');
        $this->outputs = self::linesOf($entries, 'out');
    }

    /**
     * Checks a written line against the next recorded input.
     */
    public function write(string $line): void
    {
        $expected = array_shift($this->inputs) ?? Assert::fail("The recording expects no more input, but got {$line}.");

        if (! json_validate($expected)) {
            Assert::assertSame($expected, $line, 'A line was written that the recording does not hold.');

            return;
        }

        $expectedValue = json_decode($expected, true, flags: JSON_THROW_ON_ERROR);
        $writtenValue = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

        $comparable = self::withFakesFilled($expectedValue, $writtenValue);

        Assert::assertEquals($comparable, $writtenValue, 'A line was written that the recording does not hold.');
    }

    public function endInput(): void
    {
        Assert::assertSame([], $this->inputs, 'The input ended before the recording\'s did.');
    }

    public function readLine(): Option
    {
        $line = array_shift($this->outputs);

        return Option::fromValue($line);
    }

    /**
     * Closes the connection.
     */
    public function close(): void
    {
        $this->isClosed = true;
    }

    /**
     * Whether a recorded value stands for whatever the real run wrote: a fake- value or a zero UUID.
     */
    public static function isFake(string $value): bool
    {
        return str_starts_with($value, self::FAKE_PREFIX) || preg_match(self::ZERO_UUID, $value) === 1;
    }

    /**
     * The recorded value with each sanitized value taken from the written one.
     */
    public static function withFakesFilled(mixed $expected, mixed $written): mixed
    {
        if (is_string($expected) && self::isFake($expected)) {
            return $written;
        }

        if (! is_array($expected) || ! is_array($written)) {
            return $expected;
        }

        foreach ($expected as $key => $value) {
            $expected[$key] = self::withFakesFilled($value, $written[$key] ?? null);
        }

        return $expected;
    }

    /**
     * The lines of the recording in one direction.
     *
     * @param  list<array{direction: string, line: string}>  $entries
     * @return list<string>
     */
    private static function linesOf(array $entries, string $direction): array
    {
        $matching = array_filter($entries, static fn (array $entry): bool => $entry['direction'] === $direction);

        return array_values(array_column($matching, 'line'));
    }
}
