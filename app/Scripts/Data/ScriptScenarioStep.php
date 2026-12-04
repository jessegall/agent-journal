<?php

declare(strict_types=1);

namespace App\Scripts\Data;

use App\Profiles\Exceptions\ProfileDraftRefused;
use JsonException;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ScriptScenarioStep extends Data
{
    /**
     * @param list<string> $expectedCommands
     * @param list<ScriptScenarioResponse> $reads
     * @param list<ScriptScenarioResponse> $commandResults
     */
    public function __construct(
        public readonly string $trigger,
        public readonly string $payload = '{}',
        public readonly array $expectedCommands = [],
        public readonly int $expectedExit = 0,
        #[DataCollectionOf(ScriptScenarioResponse::class)]
        public readonly array $reads = [],
        #[DataCollectionOf(ScriptScenarioResponse::class)]
        public readonly array $commandResults = [],
        public readonly bool $expectedRefusal = false,
    ) {}

    /** @return array<string, mixed> */
    public function payloadFields(): array
    {
        try {
            $fields = json_decode($this->payload, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw ProfileDraftRefused::invalidScenario();
        }

        if (! is_array($fields) || array_any(array_keys($fields), fn (int|string $key) => is_int($key))) {
            throw ProfileDraftRefused::invalidScenario();
        }

        /** @var array<string, mixed> $fields */
        return $fields;
    }

    /**
     * @param array<string, mixed> $fields
     */
    public function withPayloadFields(array $fields): self
    {
        return clone ($this, ['payload' => json_encode((object) $fields, JSON_THROW_ON_ERROR)]);
    }

    public function responseToCommand(string $name): bool|null
    {
        return self::responseNamed($this->commandResults, $name);
    }

    public function responseToRead(string $name): bool|null
    {
        return self::responseNamed($this->reads, $name);
    }

    /** @param list<ScriptScenarioResponse> $responses */
    private static function responseNamed(array $responses, string $name): bool|null
    {
        return array_find($responses, fn (ScriptScenarioResponse $response) => $response->name === $name)?->passed;
    }
}
