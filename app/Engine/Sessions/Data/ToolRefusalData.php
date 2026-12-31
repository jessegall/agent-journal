<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Data;

use App\Engine\Attributes\RawData;
use App\Engine\Data\CommandData;

/**
 * A tool that failed without a finish hook: the tool's name and the reason it gave.
 */
final class ToolRefusalData extends CommandData
{
    /**
     * @param  string  $toolName
     * @param  string  $reason
     * @param  array<string, mixed>  $callMeta  what the driver said of the call, such as its own id for it
     */
    public function __construct(
        public readonly string $toolName,
        public readonly string $reason,
        #[RawData('what the driver said of the call, as it came in')]
        public readonly array $callMeta = [],
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $toolName
     * @param  string  $reason
     * @param  array<string, mixed>  $callMeta
     * @return static
     */
    public static function new(string $toolName, string $reason, array $callMeta = []): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
