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
        if (! $input instanceof Data || ! $input instanceof RoutineData) {
            throw RoutinePayloadInvalid::forType($input::class);
        }

        return $input->toArray();
    }

    public function decode(string $type, array $payload): object
    {
        if (! Reflector::extendsType($type, Data::class) || ! Reflector::matchesType($type, RoutineData::class)) {
            throw RoutinePayloadInvalid::forType($type);
        }

        try {
            $data = $type::validateAndCreate($payload);
        } catch (ValidationException|TypeError $failure) {
            throw RoutinePayloadInvalid::forType($type, $failure);
        }

        if (RoutinePayload::canonical($data->toArray()) !== RoutinePayload::canonical($payload)) {
            throw RoutinePayloadInvalid::forType($type);
        }

        return $data;
    }
}
