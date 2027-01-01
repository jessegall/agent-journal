<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\NoHiddenSigns;
use App\Engine\Data\Attributes\PlainAscii;
use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Optional;

/**
 * A tool of Dockerfile lines an agent proposes for an image, and why.
 */
final class ProposeImageToolData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120), NoHiddenSigns]
        public readonly string $name,
        #[Filled, Max(4000), PlainAscii]
        public readonly string $lines,
        #[Trimmed]
        #[Filled, Max(200), Regex('/^[A-Za-z0-9][A-Za-z0-9._+-]*(\s+\S+)*$/'), PlainAscii]
        public readonly string $check,
        #[Trimmed]
        #[Filled, Max(300), NoHiddenSigns]
        public readonly string $reason,
        #[Filled, Max(120)]
        public readonly string|Optional $toolkit = new Optional(),
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(
        string $name,
        string $lines,
        string $check,
        string $reason,
        string|Optional $toolkit = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The tool as it is saved once it is approved.
     */
    public function tool(): CustomToolData
    {
        if ($this->toolkit instanceof Optional) {
            return CustomToolData::new($this->name, $this->lines, $this->check);
        }

        return CustomToolData::new($this->name, $this->lines, $this->check, $this->toolkit);
    }
}
