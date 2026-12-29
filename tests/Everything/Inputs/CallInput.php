<?php

declare(strict_types=1);

namespace Tests\Everything\Inputs;

use App\Engine\Data\JournalDto;

/**
 * What one call sends, with a few words on what sort of input it is.
 */
final class CallInput extends JournalDto
{
    /**
     * @param  string  $name
     * @param  array<string, mixed>  $values
     * @param  bool  $isValid  whether the rules allow it
     * @param  bool  $mustBeRefused  whether taking it is a fault; a long text or an id where any text fits may be taken
     */
    public function __construct(
        public readonly string $name,
        public readonly array $values,
        public readonly bool $isValid = true,
        public readonly bool $mustBeRefused = false,
    ) {}
}
