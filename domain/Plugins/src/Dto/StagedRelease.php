<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

/**
 * A checked package whose files are kept under their digest, ready to be recorded.
 */
final readonly class StagedRelease
{
    public function __construct(public StagedPackage $staged, public string $digest) {}
}
