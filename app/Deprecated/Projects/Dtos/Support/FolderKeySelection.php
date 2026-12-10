<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Dtos\Support;

/**
 * The linked folder a caller asks about, by the digest of its key.
 *
 * @deprecated
 */
final readonly class FolderKeySelection
{
    public function __construct(public string $digest) {}
}
