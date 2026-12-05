<?php

declare(strict_types=1);

namespace Tests\Fixtures\Architecture\SwallowedFailures;

use JsonException;
use RuntimeException;

final class ReadRecords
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
}
