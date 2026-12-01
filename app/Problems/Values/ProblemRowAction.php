<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Problems\Contracts\ProblemChange;
use App\Problems\Enums\ProblemRowActionType;
use App\Problems\ProblemPreferences;
use App\Support\ActorReference;
use Generator;

/**
 * One owner action on the version of a problem they saw.
 */
final readonly class ProblemRowAction implements ProblemChange
{
    public function __construct(
        public ProblemRowActionType $action,
        public ProblemVersion $version,
    ) {}

    public function apply(
        ProblemPreferences $preferences,
        ActorReference $owner,
        string $key,
    ): Generator {
        match ($this->action) {
            ProblemRowActionType::Ignore => $preferences->ignore($owner, $this->version),
            ProblemRowActionType::Show => $preferences->show($owner, $this->version),
        };
    }
}
