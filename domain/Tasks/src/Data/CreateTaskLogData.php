<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\CommandData;
use Laravel\Mcp\Request;
use Override;

/**
 * A new log line: its text, and whether the work differs from what the task states.
 */
final class CreateTaskLogData extends CommandData
{
    public function __construct(
        public readonly string $text,
        public readonly bool $isImportant = false,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $text, bool $isImportant = false): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The value class built from the tool's arguments, read its own way and checked by its rules.
     */
    #[Override]
    public static function fromTool(Request $request): static
    {
        return self::validateAndCreate([
            'text' => $request->string('text')->toString(),
            'isImportant' => $request->boolean('important'),
        ]);
    }
}
