<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Dtos\Support;

/**
 * The revocations made against one source of permissions, such as a profile's revision.
 *
 * @deprecated
 */
final readonly class RevocationSelection
{
    public function __construct(public string $source) {}
}
