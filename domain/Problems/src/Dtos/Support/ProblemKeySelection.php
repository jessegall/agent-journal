<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos\Support;

/**
 * The active problem keys a caller asks about.
 *
 * @deprecated
 */
final readonly class ProblemKeySelection
{
    /**
     * @param  list<string>  $keys
     */
    public function __construct(public array $keys) {}
}
