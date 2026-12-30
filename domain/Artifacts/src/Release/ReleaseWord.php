<?php

declare(strict_types=1);

namespace Domain\Artifacts\Release;

/**
 * Words of a public copy and where they stand: in the text, an attribute or a style.
 */
final readonly class ReleaseWord
{
    public function __construct(
        public string $where,
        public string $words,
    ) {}
}
