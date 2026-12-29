<?php

declare(strict_types=1);

namespace Domain\Profiles\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * What a copy of a profile is made with; without a name it is named as a copy of the profile.
 */
final class DuplicateProfileData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string|Optional $name = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string|Optional $name = new Optional()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The name that was given, or this one when none was.
     */
    public function nameOr(string $usualName): string
    {
        if ($this->name instanceof Optional) {
            return $usualName;
        }

        return $this->name;
    }
}
