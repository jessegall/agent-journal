<?php

declare(strict_types=1);

namespace Domain\Skills\Data;

use Spatie\LaravelData\Attributes\Validation\Regex;
use App\Engine\Texts\OneLine;
use App\Engine\Domains\Attributes\ChildValue;
use App\Engine\Attributes\RawData;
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
    /**
     * @param  string  $name
     * @param  string  $description
     * @param  string  $body
     * @param  bool  $isRequired
     * @param  list<array<string, mixed>>  $triggers  the rows of the conditions of when it is read
     */
    public function __construct(
        #[Trimmed]
        #[Max(120), Regex(OneLine::PATTERN)]
        public readonly string $name,
        #[Filled, Max(400)]
        public readonly string $description,
        #[Filled]
        public readonly string $body,
        public readonly bool $isRequired = false,
        #[ChildValue]
        #[RawData('rows of conditions, checked by TriggerConditionFactory as they are saved')]
        public readonly array $triggers = [],
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return ['triggers.*' => ['array']];
    }

    /**
     * The values, checked by their rules.
     *
     * @param  string  $name
     * @param  string  $description
     * @param  string  $body
     * @param  bool  $isRequired
     * @param  list<array<string, mixed>>  $triggers
     * @return static
     */
    public static function new(
        string $name,
        string $description,
        string $body,
        bool $isRequired = false,
        array $triggers = [],
    ): static {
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
            'triggers' => $request->array('triggers'),
        ]);
    }
}
