<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Plugins\Enums\CheckReach;

/**
 * What a check reads of its folder: how much of it, and from which branch and commit its changes count.
 */
final readonly class CheckRange
{
    /**
     * @param  CheckReach  $reach
     * @param  Option<string>  $mainBranch  the branch of the project; without one Git says which is the main branch
     * @param  Option<string>  $lastWhole  the commit the last check of the whole project read
     */
    public function __construct(
        public CheckReach $reach,
        public Option $mainBranch = new None(),
        public Option $lastWhole = new None(),
    ) {}

    /**
     * The whole project.
     */
    public static function whole(): self
    {
        return new self(CheckReach::Project);
    }

    /**
     * The range as the script that copies the files reads it.
     *
     * @return array<string, string>
     */
    public function values(): array
    {
        return [
            'REACH' => $this->reach->value,
            'MAIN_BRANCH' => $this->mainBranch->getOrElse(''),
            'SINCE' => $this->lastWhole->getOrElse(''),
        ];
    }
}
