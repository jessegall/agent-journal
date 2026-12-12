<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use App\Engine\Data\JournalData;
use Laravel\Mcp\Request;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new skill is made with.
 */
final class CreateSkillData extends JournalData
{
    public function __construct(
        #[Max(120)]
        public readonly string $name,
        #[Max(400)]
        public readonly string $description,
        public readonly string $body,
        public readonly bool $isRequired = false,
    ) {}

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
