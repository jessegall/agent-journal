<?php

declare(strict_types=1);

namespace Domain\Instructions\Shipping;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Instructions\InstructionReader;
use App\Engine\Options\Option;
use Domain\Instructions\Models\ShippedInstruction;
use Illuminate\Container\Attributes\Scoped;

/**
 * The pieces of instructions this version of the journal and its domains ship.
 */
#[Scoped]
final readonly class ShippedInstructions
{
    public function __construct(private InstructionReader $reader, private Journal $journal) {}

    /**
     * Every shipped piece.
     *
     * @return list<Instruction>
     */
    public function all(): array
    {
        return $this->reader->shippedPieces($this->journal->domains()->make());
    }

    /**
     * The piece shipped under the key; none when nothing is.
     *
     * @param  string  $key
     * @return Option<Instruction>
     */
    public function pieceOfKey(string $key): Option
    {
        return Option::fromValue(array_find($this->all(), self::hasKey(?, $key)));
    }

    /**
     * The piece of the record as this version ships it.
     *
     * @param  ShippedInstruction  $instruction
     * @return Option<Instruction>
     */
    public function pieceOf(ShippedInstruction $instruction): Option
    {
        return $this->pieceOfKey((string) $instruction->shipped_key);
    }

    /**
     * Whether the piece is shipped under the key.
     */
    private static function hasKey(Instruction $piece, string $key): bool
    {
        return $piece->key === $key;
    }
}
