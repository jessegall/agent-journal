<?php

declare(strict_types=1);

namespace App\Bus\Routines;

interface PayloadCodec
{
    /**
     * @return array<string|int, mixed>
     */
    public function encode(object $input): array;

    /**
     * @param  array<string|int, mixed>  $payload
     */
    public function decode(string $type, array $payload): object;
}
