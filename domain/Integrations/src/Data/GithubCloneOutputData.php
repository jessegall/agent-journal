<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use Spatie\LaravelData\Data;

final class GithubCloneOutputData extends Data
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(public readonly array $lines = []) {}
}
