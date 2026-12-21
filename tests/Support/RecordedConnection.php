<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Drivers\Contracts\DriverConnection;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\DecodesAnyJson;
use Override;
use PHPUnit\Framework\Assert;
use Tests\Support\Dto\RecordedLine;

/**
 * One start of a recorded driver. A line read skips the recorded input still to come, since input and output arrive
 * at their own pace in a real run, and each line written must match the next recorded input in order.
 */
final class RecordedConnection implements DriverConnection
{
    /**
     * The fake prefix.
     */
    private const string FAKE_PREFIX = 'fake-';

    /**
     * The zero uuid.
     */
    private const string ZERO_UUID = '/^00000000-0000-4000-8000-\d{12}$/';

    /**
     * What a test says of a line that the recording does not hold.
     */
    private const string UNEXPECTED_LINE = 'A line was written that the recording does not hold.';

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
     * @param  list<RecordedLine>  $entries
     */
    public function __construct(array $entries)
    {
        $this->inputs = self::linesOf($entries, 'in');
        $this->outputs = self::linesOf($entries, 'out');
    }

    /**
     * Checks a written line against the next recorded input.
     */
    #[Override]
    #[DecodesAnyJson]
    public function write(string $line): void
    {
        $expected = array_shift($this->inputs) ?? Assert::fail("The recording expects no more input, but got {$line}.");

        if (! json_validate($expected)) {
            Assert::assertSame($expected, $line, self::UNEXPECTED_LINE);

            return;
        }

        $writtenValue = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

        self::assertMatchesRecording($expected, $writtenValue, self::UNEXPECTED_LINE);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function endInput(): void
    {
        Assert::assertSame([], $this->inputs, 'The input ended before the recording\'s did.');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readLine(): Option
    {
        $line = array_shift($this->outputs);

        return Option::fromValue($line);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function letGo(): void
    {
        $this->close();
    }

    /**
     * Closes the connection.
     */
    #[Override]
    public function close(): void
    {
        $this->isClosed = true;
    }

    /**
     * Asserts that a value matches the recorded JSON, each recorded fake value standing for whatever the run wrote.
     */
    #[DecodesAnyJson]
    public static function assertMatchesRecording(string $recordedJson, mixed $actual, string $message): void
    {
        $recorded = json_decode($recordedJson, true, flags: JSON_THROW_ON_ERROR);
        $comparable = self::withFakesFilled($recorded, $actual);

        Assert::assertEquals($comparable, $actual, $message);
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
        if (self::isFakeText($expected)) {
            return $written;
        }

        if (self::isNotBothArrays($expected, $written)) {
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
     * @param  list<RecordedLine>  $entries
     * @param  string  $direction
     * @return list<string>
     */
    private static function linesOf(array $entries, string $direction): array
    {
        $matching = array_filter($entries, static fn (RecordedLine $entry): bool => $entry->isInDirection($direction));

        return array_values(array_map(static fn (RecordedLine $entry): string => $entry->line, $matching));
    }

    /**
     * Whether the expected value is a text that stands for a fake value.
     *
     * @param  mixed  $expected
     *
     * @phpstan-assert-if-true =string $expected
     *
     * @return bool
     */
    private static function isFakeText(mixed $expected): bool
    {
        return is_string($expected) && self::isFake($expected);
    }

    /**
     * Whether the expected and the written value are not both arrays.
     *
     * @param  mixed  $expected
     * @param  mixed  $written
     *
     * @phpstan-assert-if-false =array<array-key, mixed> $expected
     * @phpstan-assert-if-false =array<array-key, mixed> $written
     *
     * @return bool
     */
    private static function isNotBothArrays(mixed $expected, mixed $written): bool
    {
        return ! is_array($expected) || ! is_array($written);
    }
}
