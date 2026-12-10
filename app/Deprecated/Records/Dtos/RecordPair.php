<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Dtos;

use App\Deprecated\Support\Data\RecordIdentity;
use Spatie\LaravelData\Dto;

/**
 * The two records a link joins: the one it starts from and the one it points to.
 *
 * @deprecated
 */
final class RecordPair extends Dto
{
    public function __construct(public readonly RecordIdentity $source, public readonly RecordIdentity $target) {}
}
