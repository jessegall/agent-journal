<?php

declare(strict_types=1);

namespace App\Bus\Routines;

abstract readonly class PayloadCodec
{
    /**
     * @return array<string|int, mixed>
     */
    abstract public function encode(object $input): array;

    /**
     * @param  array<string|int, mixed>  $payload
     */
    abstract public function decode(string $type, array $payload): object;
}
