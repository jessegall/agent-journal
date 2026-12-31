<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

/**
 * The versions of the screens that were given up, apart for those never made before and those made before.
 */
final readonly class GivenUpVersions
{
    /**
     * @param  list<string>  $first
     * @param  list<string>  $again
     */
    public function __construct(
        public array $first,
        public array $again,
    ) {}
}
