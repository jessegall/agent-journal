<?php

declare(strict_types=1);

namespace Domain\Scripts\Language\Grammar\Nodes;

use App\Engine\Data\JournalData;
use Domain\Scripts\Language\Lexing\SourcePositionData;

/**
 * One named value of a DISPATCH.
 */
final class ArgumentNode extends JournalData implements Node
{
    /**
     * The name a value given without a name stands under, which no name in a script can be.
     */
    public const string UNNAMED = '*';

    public function __construct(
        public readonly string $name,
        public readonly OperandNode $value,
        public readonly SourcePositionData $position,
    ) {}

    /**
     * The value of the name, where it stands.
     */
    public static function of(string $name, OperandNode $value, SourcePositionData $position): self
    {
        return new self($name, $value, $position);
    }
}
