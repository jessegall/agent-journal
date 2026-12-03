<?php

declare(strict_types=1);

namespace App\Problems\Data;

use App\Problems\Contracts\ProblemChange;
use App\Problems\Enums\ProblemRowActionType;
use App\Problems\ProblemPreferences;
use App\Support\ActorReference;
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
