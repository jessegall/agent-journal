<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\Contracts\ReleaseValidator;

/**
 * Runs the release checks of every enabled domain.
 */
final readonly class ReleaseValidatorReader
{
    public function __construct(
        private Journal $journal,
    ) {}

    /**
     * One line per fault the release ships, from every domain's checks; none when the release is whole.
     *
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];

        foreach ($this->journal->extensions()->implementing(ReleaseValidator::class)->make() as $validator) {
            $problems = [...$problems, ...$validator->problems()];
        }

        return $problems;
    }
}
