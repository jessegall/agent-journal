<?php

declare(strict_types=1);

namespace Domain\Artifacts\System;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Artifacts\Dto\HeldUpload;

/**
 * What reading a zip of a design system came to: what is wrong, what is left out, what is good, and its files held
 * beside the kept ones.
 */
final readonly class SystemIntake
{
    /**
     * @param  list<SystemLine>  $faults
     * @param  list<SystemLine>  $leftOut
     * @param  list<SystemLine>  $good
     * @param  list<HeldUpload>  $files
     * @param  int  $count  how many files the zip holds
     * @param  Option<string>  $name  what tokens.json calls it
     */
    public function __construct(
        public array $faults,
        public array $leftOut = [],
        public array $good = [],
        public array $files = [],
        public int $count = 0,
        public Option $name = new None(),
    ) {}

    /**
     * Whether nothing is wrong with it.
     */
    public function isTaken(): bool
    {
        return $this->faults === [];
    }
}
