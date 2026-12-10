<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use Domain\Scripts\Dtos\ScriptScenarioPayload;
use Domain\Scripts\Exceptions\ScriptInputRefused;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Sometimes;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use TypeError;

/**
 * @deprecated
 */
#[TypeScript]
final class ScriptScenarioStep extends Data
{
    /**
     * @param  list<string>  $expectedCommands
     * @param  list<ScriptScenarioResponse>  $reads
     * @param  list<ScriptScenarioResponse>  $commandResults
     */
    public function __construct(
        public readonly string $trigger,
        #[Sometimes]
        public readonly string $payload = '{}',
        #[Sometimes, Present]
        public readonly array $expectedCommands = [],
        #[Sometimes]
        public readonly int $expectedExit = 0,
        #[DataCollectionOf(ScriptScenarioResponse::class), Sometimes, Present]
        public readonly array $reads = [],
        #[DataCollectionOf(ScriptScenarioResponse::class), Sometimes, Present]
        public readonly array $commandResults = [],
        #[Sometimes]
        public readonly bool $expectsRefusal = false,
        #[Sometimes]
        public readonly bool $expectsOutcome = true,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function payloadFields(): array
    {
        $payload = ltrim($this->payload);

        if ($this->hasInvalidPayload($payload)) {
            throw ScriptInputRefused::invalidScenario();
        }

        $fields = $this->decodedFields();

        $keys = array_keys($fields);

        if ($this->hasNumericFieldKeys($keys)) {
            throw ScriptInputRefused::invalidScenario();
        }

        /**
         * @var array<string, mixed> $fields
         */
        return $fields;
    }

    /** @param list<array-key> $keys */
    private function hasNumericFieldKeys(array $keys): bool
    {
        return array_filter($keys, is_int(...)) !== [];
    }

    /**
     * @param  array<string, mixed>  $fields
     */
    public function withPayloadFields(array $fields): self
    {
        return clone ($this, ['payload' => json_encode((object) $fields, JSON_THROW_ON_ERROR)]);
    }

    public function responseToCommand(string $name): bool|null
    {
        return self::responseNamed($this->commandResults, $name);
    }

    public function readResponse(string $name): bool|null
    {
        return self::responseNamed($this->reads, $name);
    }

    /**
     * @param  list<ScriptScenarioResponse>  $responses
     */
    private static function responseNamed(array $responses, string $name): bool|null
    {
        return array_find($responses, fn (ScriptScenarioResponse $response) => $response->name === $name)?->isSuccessful;
    }

    /** @return array<array-key, mixed> */
    private function decodedFields(): array
    {
        try {
            $fields = ScriptScenarioPayload::from('{"fields":'.$this->payload.'}')->fields;
        } catch (CannotCreateData|TypeError) {
            throw ScriptInputRefused::invalidScenario();
        }

        return $fields;
    }

    private function hasInvalidPayload(string $payload): bool
    {
        return ! str_starts_with($payload, '{') || ! json_validate($this->payload);
    }
}
