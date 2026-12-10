<?php

declare(strict_types=1);

namespace App\Deprecated\States\Dtos;

use App\Deprecated\Support\Data\RecordIdentity;
use Spatie\LaravelData\Dto;

/**
 * @deprecated
 */
final class WorkReference extends Dto
{
    public function __construct(public readonly string $key) {}

    public static function free(string $chain): self
    {
        return new self('free:'.$chain);
    }

    public static function forRecord(RecordIdentity $record): self
    {
        return new self($record->type.':'.$record->id);
    }
}
