<?php

declare(strict_types=1);

namespace Domain\Integrations\Dtos\Support;

/**
 * The one-time code a caller asks about, by its digest.
 */
final readonly class CodeDigestSelection
{
    public function __construct(public string $codeDigest) {}
}
