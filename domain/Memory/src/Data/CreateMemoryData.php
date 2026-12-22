<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Memory\Enums\MemoryStatus;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new memory is made with.
 */
final class CreateMemoryData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(1000)]
        public readonly string $text,
        #[Between(0, 9)]
        public readonly int $weight,
        public readonly MemoryStatus $status = MemoryStatus::Active,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $text, int $weight, MemoryStatus $status = MemoryStatus::Active): static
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
            'weight' => $request->integer('weight'),
            'status' => $request->boolean('permanent') ? MemoryStatus::Permanent : MemoryStatus::Active,
        ]);
    }
}
