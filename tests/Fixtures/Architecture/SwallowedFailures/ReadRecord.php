<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\SwallowedFailures;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use JsonException;
use RuntimeException;

final class ReadRecord
{
    public function unreported(callable $read): void
    {
        try {
            $read();
        } catch (RuntimeException) {
        }
    }

    public function missing(callable $read): array
    {
        try {
            return $read();
        } catch (RuntimeException) {
            return [];
        }
    }

    public function skipped(array $reads): void
    {
        foreach ($reads as $read) {
            try {
                $read();
            } catch (RuntimeException) {
                continue;
            }
        }
    }

    public function malformedInput(string $input): array|null
    {
        try {
            return json_decode($input, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $invalidInput) {
            return null;
        }
    }

    public function reported(callable $read): void
    {
        try {
            $read();
        } catch (RuntimeException $failure) {
            report($failure);
        }
    }

    public function sealedInput(string $sealed, Encrypter $encrypter): array|null
    {
        try {
            return json_decode($encrypter->decryptString($sealed), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|JsonException) {
            return null;
        }
    }
}
