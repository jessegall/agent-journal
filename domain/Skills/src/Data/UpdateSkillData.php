<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * The changes to a skill; a field left out is not changed.
 */
final class UpdateSkillData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $name = new Optional(),
        #[Max(400)]
        public readonly string|Optional $description = new Optional(),
        public readonly string|Optional $body = new Optional(),
        #[MapInputName('required')]
        public readonly bool|Optional $isRequired = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string|Optional $name = new Optional(),
        string|Optional $description = new Optional(),
        string|Optional $body = new Optional(),
        bool|Optional $isRequired = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The new name, or the current one when the name does not change.
     */
    public function nameOr(string $current): string
    {
        if ($this->name instanceof Optional) {
            return $current;
        }

        return $this->name;
    }
}
