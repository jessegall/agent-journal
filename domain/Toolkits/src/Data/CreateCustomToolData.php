<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;

/**
 * A missing tool written by hand: its name, the Dockerfile lines that install it, and the command that checks it, its
 * first word the command agents type.
 */
final class CreateCustomToolData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Filled, Max(120)]
        public readonly string $name,
        #[Filled, Max(4000)]
        public readonly string $lines,
        #[Trimmed]
        #[Filled, Max(200), Regex('/^[A-Za-z0-9][A-Za-z0-9._+-]*(\s+\S+)*$/')]
        public readonly string $check,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $name, string $lines, string $check): static
    {
        return self::validateAndCreate(get_defined_vars());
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
        return array_values(preg_split('/\s+/', $this->check) ?: []);
    }
}
