<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use App\Actors\ActorReference;
use Domain\Problems\Contracts\ProblemChange;
use Domain\Problems\Enums\ProblemRowActionType;
use Domain\Problems\Support\ProblemPreferences;
use Spatie\LaravelData\Dto;

/**
 * One owner action on the version of a problem they saw.
 */
final class ProblemRowAction extends Dto implements ProblemChange
{
    public function __construct(
        public readonly ProblemRowActionType $action,
        public readonly ProblemVersion $version,
    ) {}

    public function apply(ProblemPreferences $preferences, ActorReference $owner): void
    {
        match ($this->action) {
            ProblemRowActionType::Ignore => $preferences->ignore($owner, $this->version),
            ProblemRowActionType::Show => $preferences->show($owner, $this->version),
        };
    }
}
