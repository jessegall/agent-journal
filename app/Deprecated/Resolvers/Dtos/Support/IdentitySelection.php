<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

use App\Deprecated\Support\Data\RecordIdentity;

/**
 * The record a caller asks about, by its identity.
 *
 * @deprecated
 */
final readonly class IdentitySelection
{
    public function __construct(public RecordIdentity $record) {}
}
