<?php

declare(strict_types=1);

namespace Domain\Instructions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Instructions\Attributes\InstructionText;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Optional;

/**
 * The changes to a piece of instructions; a field left out is not changed.
 */
final class UpdateUserInstructionData extends CommandData
{
    /**
     * @param  string|Optional  $name
     * @param  string|Optional  $body
     * @param  bool|Optional  $isEnabled
     * @param  int|Optional  $textVersion  the version of the text the changes were written on; left out by who read none
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Present, InstructionText]
        public readonly string|Optional $body = new Optional(),
        #[MapInputName('enabled')]
        public readonly bool|Optional $isEnabled = new Optional(),
        public readonly int|Optional $textVersion = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $name = new Optional(),
        string|Optional $body = new Optional(),
        bool|Optional $isEnabled = new Optional(),
        int|Optional $textVersion = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * Whether somebody wrote in the text on its page, which sends the version it started from.
     */
    public function isWritten(): bool
    {
        return ! $this->textVersion instanceof Optional;
    }
}
