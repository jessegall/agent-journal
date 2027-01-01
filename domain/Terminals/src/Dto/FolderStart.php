<?php

declare(strict_types=1);

namespace Domain\Terminals\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\ProjectContract;

/**
 * What a new agent in a linked folder starts with: the user whose machine it is, that machine and the program.
 */
final class FolderStart extends JournalDto
{
    /**
     * @param  string  $ownerId
     * @param  ProjectContract  $project
     * @param  AccountProvider  $provider
     * @param  string  $machine  the digest of the mark of the machine
     * @param  Option<string>  $machineName
     * @param  string  $folder  the linked folder the agent works in
     * @param  bool  $skipsPermissions  as the last chat of this folder on that machine did
     */
    public function __construct(
        public readonly string $ownerId,
        public readonly ProjectContract $project,
        public readonly AccountProvider $provider,
        public readonly string $machine,
        public readonly Option $machineName,
        public readonly string $folder,
        public readonly bool $skipsPermissions,
    ) {}
}
