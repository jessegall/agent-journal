<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Attributes\RawData;
use App\Engine\Data\JournalData;
use Domain\Toolkits\Attributes\ValidEntryDefinition;
use Domain\Toolkits\Contracts\EntryDefinition;
use Domain\Toolkits\Dto\EntryLink;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Enums\StepSource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The definition of a catalogue entry as it is sent and stored: its type and its value, checked for exactly the keys
 * of that type at every depth before it is read.
 */
#[TypeScript]
final class EntryDefinitionData extends JournalData
{
    /**
     * @param  EntryType  $type
     * @param  array<string, mixed>  $value
     */
    public function __construct(
        public readonly EntryType $type,
        #[ValidEntryDefinition]
        #[RawData('a definition as it was sent, read through typed()')]
        public readonly array $value,
    ) {}

    /**
     * The stored form of a typed definition.
     */
    public static function of(EntryDefinition $typed): self
    {
        return self::from([
            'type' => $typed->entryType(),
            'value' => $typed->toArray(),
        ]);
    }

    /**
     * The value as the definition of its type, checked at its first use: one import or build reads it many times.
     */
    public function typed(): EntryDefinition
    {
        return once($this->checked(...));
    }

    /**
     * The definition of an install step.
     */
    public function installStep(): InstallStepData
    {
        $typed = $this->typed();

        assert($typed instanceof InstallStepData);

        return $typed;
    }

    /**
     * The definition of a tool.
     */
    public function tool(): ToolDefinitionData
    {
        $typed = $this->typed();

        assert($typed instanceof ToolDefinitionData);

        return $typed;
    }

    /**
     * Reads the value as the definition of its type.
     */
    private function checked(): EntryDefinition
    {
        $class = match ($this->type) {
            EntryType::Toolkit => ToolkitDefinitionData::class,
            EntryType::Tool => ToolDefinitionData::class,
            EntryType::Step => InstallStepData::class,
        };

        ValidEntryDefinition::assertKeys($this->type, $this->value);

        return $class::validateAndCreate($this->value);
    }

    /**
     * The definition as it is stored: its type and its checked value.
     *
     * @return array{type: string, value: array<string, mixed>}
     */
    public function stored(): array
    {
        return [
            'type' => $this->type->value,
            'value' => $this->typed()->toArray(),
        ];
    }

    /**
     * The entries this definition names, each with its required type.
     *
     * @return list<EntryLink>
     */
    public function links(): array
    {
        return $this->typed()->links();
    }

    /**
     * Whether this definition is of the given type.
     */
    public function hasType(EntryType $type): bool
    {
        return $this->type->is($type);
    }

    /**
     * The digest of an install step's reviewed recipe.
     */
    public function recipeDigest(): string
    {
        return (string) $this->value['recipeDigest'];
    }

    /**
     * Whether this is an install step of Dockerfile lines.
     */
    public function runsLines(): bool
    {
        return $this->hasType(EntryType::Step) && $this->stepSource()->is(StepSource::Lines);
    }

    /**
     * Where an install step's definition says it was reviewed.
     */
    public function stepSource(): StepSource
    {
        return StepSource::from($this->value['source']);
    }
}
