<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentPlace;

/**
 * Where an agent whose program ended ran, as its chat stood when it was asked to go on. A program that takes the start
 * itself gives the digest of the token it made for the new run.
 */
final class AtPreviousHost extends JournalDto implements AgentPlace
{
    /**
     * @param  string  $chatId
     * @param  string  $lastRunId
     * @param  int  $version
     * @param  Option<string>  $tokenHash
     */
    public function __construct(
        public readonly string $chatId,
        public readonly string $lastRunId,
        public readonly int $version,
        public readonly Option $tokenHash = new None(),
    ) {}
}
