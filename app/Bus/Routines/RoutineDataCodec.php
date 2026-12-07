<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Contracts\RoutineData;
use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Support\Reflection\Reflector;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Data;
use TypeError;

final readonly class RoutineDataCodec extends PayloadCodec
{
    public function encode(object $input): array
    {
        if ($this->hasInvalidRoutineData($input)) {
            throw RoutinePayloadInvalid::forType($input::class);
        }

        return $input->toArray();
    }

    public function decode(string $type, array $payload): object
    {
        if ($this->hasInvalidRoutineDataType($type)) {
            throw RoutinePayloadInvalid::forType($type);
        }

        try {
            $data = $type::validateAndCreate($payload);
        } catch (ValidationException|TypeError $failure) {
            throw RoutinePayloadInvalid::forType($type, $failure);
        }

        if ($this->hasChangedPayload($data, $payload)) {
            throw RoutinePayloadInvalid::forType($type);
        }

        return $data;
    }

    /** @phpstan-assert-if-false =\Spatie\LaravelData\Data $input */
    private function hasInvalidRoutineData(object $input): bool
    {
        return ! $input instanceof Data || ! $input instanceof RoutineData;
    }

    private function hasInvalidRoutineDataType(string $type): bool
    {
        return ! Reflector::extendsType($type, Data::class) || ! Reflector::matchesType($type, RoutineData::class);
    }

    /** @param  array<array-key, mixed>  $payload */
    private function hasChangedPayload(\Spatie\LaravelData\Data $data, array $payload): bool
    {
        return RoutinePayload::canonical($data->toArray()) !== RoutinePayload::canonical($payload);
    }
}
