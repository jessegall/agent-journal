<?php

declare(strict_types=1);

namespace App\Accounts;

use App\Support\Files\Contracts\FileService;
use App\Support\Files\Dtos\FilePath;
use App\Support\Files\Enums\Permission;
use App\Support\Files\Enums\RootFolder;
use Illuminate\Container\Attributes\Config;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The user the agents' drivers are on the accounts volume. Inside their containers they run as 10001, but a rootless
 * Docker shifts every user by its own offset (10001 is 110000 on one such machine), so a login folder handed to 10001
 * would belong to someone else. A short probe container of the agent daemon finds the real user once, and it is kept.
 */
final readonly class AgentUserService
{
    /**
     * Where the user found is kept, so the probe runs once for the volume.
     */
    private const string RECORD = 'agent-user';

    public function __construct(
        private FileService $files,
        #[Config('journal.accounts.agent_user')]
        private int|string|null $configured = null,
    ) {}

    /**
     * @return Option<int>
     */
    public function cachedOwner(): Option
    {
        if ($this->hasConfiguredUserId()) {
            return Some::create((int) $this->configured);
        }

        $record = FilePath::in(RootFolder::Accounts, self::RECORD);

        return $this->files->readWhenPresent($record)->filter(ctype_digit(...))->map(intval(...));
    }

    public function remember(int $ownerId): void
    {
        $record = FilePath::in(RootFolder::Accounts, self::RECORD);
        $this->files->write($record, (string) $ownerId, Permission::Shared);
    }

    private function hasConfiguredUserId(): bool
    {
        return is_numeric($this->configured);
    }
}
