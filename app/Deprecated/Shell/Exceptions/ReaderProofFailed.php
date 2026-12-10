<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use RuntimeException;

/**
 * A reader could not be proven: the message names every failing check, with byte offsets where the output showed it,
 * and the exit statuses still lacking a real sample. The request stays awaiting proof.
 *
 * @deprecated
 */
final class ReaderProofFailed extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    /**
     * @param  list<string>  $failures
     * @param  list<int>  $unprovenStatuses
     */
    private function __construct(
        string $message,
        public readonly array $failures,
        public readonly array $unprovenStatuses,
    ) {
        parent::__construct($message);
    }

    /**
     * @param  list<string>  $failures
     * @param  list<int>  $unprovenStatuses
     */
    public static function because(array $failures, array $unprovenStatuses): self
    {
        $lines = [...$failures];

        if (self::hasUnprovenStatuses($unprovenStatuses)) {
            $lines[] = 'exit statuses without a sample: '.implode(', ', $unprovenStatuses);
        }

        return new self('The reader is not proven: '.implode('; ', $lines).'.', $failures, $unprovenStatuses);
    }

    public static function notAwaiting(string $nextStep): self
    {
        return new self("The request does not await a proof: {$nextStep}", [], []);
    }

    protected function status(): int
    {
        return 422;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }

    /**
     * @param  array<array-key, mixed>  $statuses
     *
     * @phpstan-assert-if-true !array{} $statuses
     */
    private static function hasUnprovenStatuses(array $statuses): bool
    {
        return $statuses !== [];
    }
}
