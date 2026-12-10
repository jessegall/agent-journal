<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Dtos\Support;

/**
 * The folder report a caller asks about, by the digest of the one-time code it was reported with.
 *
 * @deprecated
 */
final readonly class ReportCodeSelection
{
    public function __construct(public string $codeDigest) {}
}
