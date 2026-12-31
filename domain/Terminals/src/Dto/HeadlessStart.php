<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Terminals\Resources\TerminalChatResource;

/**
 * What a new agent beside a terminal starts with: the chat of that terminal, its project and the program.
 */
final class HeadlessStart extends JournalDto
{
    /**
     * @param  TerminalChatResource  $host
     * @param  ProjectContract  $project
     * @param  AccountProvider  $provider
     * @param  string  $role
     * @param  bool  $isWriter  whether it changes files, on a branch of its own
     * @param  Option<string>  $executionHost
     * @param  Option<string>  $commit  where the copy of a writer starts; none for the branch of its host
     */
    public function __construct(
        public readonly TerminalChatResource $host,
        public readonly ProjectContract $project,
        public readonly AccountProvider $provider,
        public readonly string $role,
        public readonly bool $isWriter,
        public readonly Option $executionHost = new None(),
        public readonly Option $commit = new None(),
    ) {}

    /**
     * Whether it works in a copy of the project: one of its own, or the one of its host.
     */
    public function isInCopy(): bool
    {
        return $this->isWriter || $this->host->isInCopy;
    }
}
