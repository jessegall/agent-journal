<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos;

use App\Deprecated\Records\Contracts\Shareable;
use App\Deprecated\Records\Contracts\ShareRecordProvider;
use Spatie\LaravelData\Dto;

/**
 * One shareable record type a domain registers: its link alias, its model, the provider that reads it and the
 * capabilities it advertises to relations that reach it.
 *
 * @deprecated
 */
final class ShareRecordDefinition extends Dto
{
    /**
     * @param  string  $modelClass  a class name, refused unless it is a Shareable model
     * @param  string  $providerClass  a class name, refused unless it is a ShareRecordProvider
     * @param  list<string>  $capabilities
     */
    public function __construct(
        public readonly string $alias,
        public readonly string $modelClass,
        public readonly string $providerClass,
        public readonly array $capabilities,
    ) {}

    /**
     * @param  list<string>  $capabilities
     */
    public function advertisesAnyOf(array $capabilities): bool
    {
        return array_intersect($this->capabilities, $capabilities) !== [];
    }
}
