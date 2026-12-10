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

    public function write(string $line): void
    {
        $expected = array_shift($this->inputs) ?? Assert::fail("The recording expects no more input, but got {$line}.");
        $expectedValue = json_decode($expected, true, flags: JSON_THROW_ON_ERROR);
        $writtenValue = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

        Assert::assertEquals($expectedValue, $writtenValue, 'A line was written that the recording does not hold.');
    }

    public function readLine(): Option
    {
        $line = array_shift($this->outputs);

        return Option::fromValue($line);
    }

    public function close(): void
    {
        $this->isClosed = true;
    }

    /**
     * @param  list<array{direction: string, line: string}>  $entries
     * @return list<string>
     */
    private static function linesOf(array $entries, string $direction): array
    {
        $matching = array_filter($entries, static fn (array $entry): bool => $entry['direction'] === $direction);

        return array_values(array_column($matching, 'line'));
    }
}
