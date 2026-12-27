<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The run and commit reported when a branch reaches its owner's repository.
 */
final class ReturnedBundle extends JournalDto
{
    /**
     * @param  string  $runId
     * @param  Option<string>  $commit
     * @param  Option<string>  $digest
     */
    public function __construct(
        public readonly string $runId,
        public readonly Option $commit = new None(),
        public readonly Option $digest = new None(),
    ) {}
}
