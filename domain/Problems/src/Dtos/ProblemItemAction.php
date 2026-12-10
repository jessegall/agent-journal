<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use Domain\Problems\Contracts\ProblemChange;
use Domain\Problems\Enums\ProblemItemActionType;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Dto;

/**
 * One owner action on the version of a problem they saw.
 *
 * @deprecated
 */
final class ProblemItemAction extends Dto implements ProblemChange
{
    public function __construct(
        public readonly ProblemItemActionType $action,
        public readonly ProblemVersion $version,
    ) {}

    /**
     * @return Option<string>
     */
    public function problemId(): Option
    {
        return Some::create($this->version->id);
    }
}
