<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use App\Actors\ActorReference;
use Domain\Problems\Contracts\ProblemChange;
use Domain\Problems\Enums\ProblemItemActionType;
use Domain\Problems\Support\ProblemPreferenceSet;
use Spatie\LaravelData\Dto;

/**
 * One owner action on the version of a problem they saw.
 */
final class ProblemItemAction extends Dto implements ProblemChange
{
    public function __construct(
        public readonly ProblemItemActionType $action,
        public readonly ProblemVersion $version,
    ) {}

    public function apply(ProblemPreferenceSet $preferences, ActorReference $owner): void
    {
        match ($this->action) {
            ProblemItemActionType::Ignore => $preferences->ignore($owner, $this->version),
            ProblemItemActionType::Show => $preferences->show($owner, $this->version),
        };
    }
}
