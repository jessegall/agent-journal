<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * What an agent says it waits for: one command it started, as it wrote it, and a short title for who reads along.
 */
final class StartAgentWaitData extends CommandData
{
    public function __construct(
        #[Min(1), Max(4000)]
        public readonly string $command,
        #[Min(1), Max(120)]
        public readonly string $title,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $command, string $title): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
