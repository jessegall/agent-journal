<?php

declare(strict_types=1);

namespace Tests\Fixtures\KeptAgents;

use App\Authorization\CommandRecords;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Http\Contracts\PageCommandGuard;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Inboxes\Commands\ArchiveInbox\ArchiveInboxCommand;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Illuminate\Contracts\Config\Repository;
use Override;

/**
 * Refuses to delete a kept agent, and to archive or delete its chat; the kept records are named in the config.
 */
final readonly class KeptAgentGuard implements PageCommandGuard
{
    public const string KEPT = 'kept_agents.ids';

    private const array TAKING_AWAY = [
        DeleteAgentCommand::class,
        ArchiveInboxCommand::class,
        DeleteInboxCommand::class,
    ];

    public function __construct(private Repository $config) {}

    #[Override]
    public function guards(string $command): bool
    {
        return in_array($command, self::TAKING_AWAY, true);
    }

    #[Override]
    public function allows(Command $command, Actor $user): bool
    {
        if (! $this->guards($command::class)) {
            return true;
        }

        $named = array_merge(...array_values(CommandRecords::idsIn($command)));

        return array_intersect($named, $this->config->array(self::KEPT, [])) === [];
    }
}
