<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos;

use Spatie\LaravelData\Dto;

/**
 * Whether a command line keeps the full output of every check and build part: allowed,
 * or refused as output_hidden with each hiding operator named.
 *
 * @deprecated
 */
final class OutputVerdict extends Dto
{
    public const string CODE = 'output_hidden';

    /**
     * @param  list<HiddenOutput>  $hidden
     */
    public function __construct(public readonly array $hidden) {}

    public function isAllowed(): bool
    {
        return $this->hidden === [];
    }
}
