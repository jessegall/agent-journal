<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Enums\OutcomeTag;
use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\Enums\ScalarType;
use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Models\RoutineRun;
use Illuminate\Contracts\Container\Container;
use Spatie\LaravelData\Data;

final readonly class RoutinePayload
{
    public function __construct(private Container $container, private RoutineRegistry $registry) {}

    /**
     * @return array<string|int, mixed>
     */
    public function actionInput(ActionDefinition $definition, Action $action): array
    {
        $codec = $this->container->make($definition->codec);
        $input = self::canonical($codec->encode($action->input));
        $decoded = $codec->decode($definition->input, $input);

        if ($decoded::class !== $definition->input) {
            throw RoutinePayloadInvalid::forType($definition->type->key());
        }

        return $input;
    }

    /**
     * @param  list<string>  $output
     */
    public function completed(RoutineRun $run, array $output): mixed
    {
        if ($run->status !== RoutineStatus::Completed || $run->result === null) {
            return null;
        }

        return $this->replay($output, $run->version, $run->result);
    }

    /**
     * @param  list<string>  $output
     */
    public function recordedAt(RoutineRun $run, int $index, array $output): mixed
    {
        $position = new HistoryPosition($run->id, HistoryPosition::MAIN, $index);
        $reader = RoutineRecord::reader(ReadRoutineEntry::class, $position);
        $entry = $reader->read()->getOrElse(null);

        if ($entry === null || $entry->outcome_tag !== OutcomeTag::Returned || $entry->result === null) {
            return null;
        }

        return $this->replay($output, $run->version, $entry->result);
    }

    public function storedAction(ActionDefinition $definition, RequestDescription $request): Action
    {
        $codec = $this->container->make($definition->codec);
        $decoded = $codec->decode($definition->input, $request->input);

        if ($decoded::class !== $definition->input) {
            throw RoutinePayloadInvalid::forType($definition->type->key());
        }

        return new Action($decoded);
    }

    /**
     * @param  array<string|int, mixed>  $payload
     */
    public function routineInput(RoutineDefinition $definition, array $payload): Data
    {
        $type = new RoutineType($definition->input, $definition->type->version);

        return $this->decodeInput($type, $payload);
    }

    /**
     * @return array<string|int, mixed>
     */
    public function freezeInput(Data $input, int $version): array
    {
        $type = new RoutineType($input::class, $version);

        return $this->encodeData($type, $input);
    }

    /**
     * @param  array<string|int, mixed>  $payload
     */
    public function decodeInput(RoutineType $type, array $payload): Data
    {
        $decoded = $this->decode($type, $payload);

        if (! $decoded instanceof Data) {
            throw RoutinePayloadInvalid::forType($type->key());
        }

        return $decoded;
    }

    /**
     * @param  list<string>  $output
     * @return array{type: string, value?: mixed}
     */
    public function freeze(array $output, int $version, mixed $result): array
    {
        foreach ($output as $name) {
            $scalar = ScalarType::tryFrom($name);

            if ($scalar !== null && $scalar->accepts($result)) {
                if ($scalar === ScalarType::Void) {
                    return ['type' => $name];
                }

                return [
                    'type' => $name,
                    'value' => $result,
                ];
            }

            if (is_object($result) && $result::class === $name) {
                $encoded = $this->encodeData(new RoutineType($name, $version), $result);

                return [
                    'type' => $name,
                    'value' => $encoded,
                ];
            }
        }

        throw RoutinePayloadInvalid::forType(implode('|', $output));
    }

    /**
     * @param  list<string>  $output
     * @param  array<string, mixed>  $payload
     */
    public function replay(array $output, int $version, array $payload): mixed
    {
        $name = $payload['type'] ?? null;

        if (! is_string($name) || ! in_array($name, $output, true)) {
            throw RoutinePayloadInvalid::forType(implode('|', $output));
        }

        $result = $payload['value'] ?? null;

        return $this->replayValue($name, $version, $result);
    }

    private function replayValue(string $name, int $version, mixed $result): mixed
    {
        $scalar = ScalarType::tryFrom($name);

        if ($scalar !== null) {
            return $this->replayScalar($scalar, $result);
        }

        if (is_array($result)) {
            return $this->decode(new RoutineType($name, $version), $result);
        }

        throw RoutinePayloadInvalid::forType($name);
    }

    private function replayScalar(ScalarType $scalar, mixed $result): mixed
    {
        if (! $scalar->accepts($result)) {
            throw RoutinePayloadInvalid::forType($scalar->value);
        }

        return $result;
    }

    /**
     * @param  array<string|int, mixed>  $payload
     * @return array<string|int, mixed>
     */
    public static function canonical(array $payload): array
    {
        if (! array_is_list($payload)) {
            ksort($payload, SORT_STRING);
        }

        return array_map(self::jsonValue(...), $payload);
    }

    /**
     * @param  array<string|int, mixed>  $payload
     */
    private function decode(RoutineType $type, array $payload): object
    {
        $codec = $this->codec($type);
        $decoded = $codec->decode($type->name, $payload);

        if ($decoded::class !== $type->name) {
            throw RoutinePayloadInvalid::forType($type->key());
        }

        return $decoded;
    }

    /**
     * @return array<string|int, mixed>
     */
    private function encodeData(RoutineType $type, object $data): array
    {
        $codec = $this->codec($type);

        return self::canonical($codec->encode($data));
    }

    private function codec(RoutineType $type): PayloadCodec
    {
        return $this->container->make($this->registry->codec($type));
    }

    private static function jsonValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return self::canonical($value);
        }

        if ($value === null || is_scalar($value)) {
            return $value;
        }

        throw RoutinePayloadInvalid::forType('JSON');
    }
}
