<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\NoHiddenSigns;
use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Optional;

/**
 * A tool written by hand: its name, the Dockerfile lines that install it, and the command that checks it, its first
 * word the command agents type; with the key of the custom toolkit it changes, left out for a new tool.
 */
final class CustomToolData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120), NoHiddenSigns]
        public readonly string $name,
        #[Filled, Max(4000), NoHiddenSigns(isOfLines: true)]
        public readonly string $lines,
        #[Trimmed]
        #[Filled, Max(200), Regex('/^[A-Za-z0-9][A-Za-z0-9._+-]*(\s+\S+)*$/'), NoHiddenSigns]
        public readonly string $check,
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
        string|Optional $toolkit = new Optional(),
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * Whether it changes a custom toolkit that exists, rather than making a new one.
     */
    public function changesToolkit(): bool
    {
        return is_string($this->toolkit);
    }

    /**
     * The key of the custom toolkit it changes; none for a new tool.
     *
     * @return Option<string>
     */
    public function toolkitKey(): Option
    {
        if ($this->toolkit instanceof Optional) {
            return new None();
        }

        return new Some($this->toolkit);
    }

    /**
     * The command the check runs, which agents type.
     */
    public function command(): string
    {
        return $this->checkWords()[0];
    }

    /**
     * What the check runs the command with.
     *
     * @return list<string>
     */
    public function arguments(): array
    {
        return array_slice($this->checkWords(), 1);
    }

    /**
     * The words of the check.
     *
     * @return list<string>
     */
    private function checkWords(): array
    {
        return preg_split('/\s+/', $this->check) ?: [];
    }
}
