<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new skill is made with.
 */
final class CreateSkillData extends CommandData
{
    public function __construct(
        #[Trimmed]
        #[Max(120)]
        public readonly string $name,
        #[Filled, Max(400)]
        public readonly string $description,
        #[Filled]
        public readonly string $body,
        public readonly bool $isRequired = false,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $name, string $description, string $body, bool $isRequired = false): static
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
            'name' => $request->string('name')->toString(),
            'description' => $request->string('description')->toString(),
            'body' => $request->string('body')->toString(),
            'isRequired' => $request->boolean('required'),
        ]);
    }
}
