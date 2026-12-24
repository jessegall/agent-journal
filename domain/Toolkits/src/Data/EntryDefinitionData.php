<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Domain\Toolkits\Attributes\ValidEntryDefinition;
use Domain\Toolkits\Contracts\EntryDefinition;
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
     * Where an install step's definition says it was reviewed.
     */
    public function stepSource(): StepSource
    {
        return StepSource::from($this->value['source']);
    }
}
