<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Problems\Contracts\ProblemChange;
use App\Problems\Enums\ProblemRowActionType;
use App\Problems\ProblemPreferences;
use App\Problems\ProblemRepairs;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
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
        ProblemRepairs $repairs,
        ProblemPreferences $preferences,
        ActorReference $owner,
        string $key,
    ): Generator {
        if ($this->action === ProblemRowActionType::Fix) {
            yield from $repairs->start($this->version, $key, CarbonImmutable::now());

            return;
        }

        match ($this->action) {
            ProblemRowActionType::AutoFix => $repairs->confirmRule($owner, $this->version, $key),
            ProblemRowActionType::Ignore => $preferences->ignore($owner, $this->version),
            ProblemRowActionType::Show => $preferences->show($owner, $this->version),
        };
    }
}
