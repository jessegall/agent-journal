<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Support\Collection;

/**
 * Reads where a new chat in a linked folder skips permission questions: only where the user's last chat of the same
 * program there, in a terminal of their own and with no flags the user gave, skipped them.
 */
final readonly class FolderPermissionReader
{
    /**
     * The most chats read, those made last first.
     */
    private const int CHAT_LIMIT = 100;

    public function __construct(private AccountProviderRegistry $providers) {}

    /**
     * The programs that skip the questions, by the folder's place; a folder or program without one asks.
     *
     * @param  string  $ownerId
     * @return Collection<string, non-empty-list<string>>
     */
    public function skippingOf(string $ownerId): Collection
    {
        $chats = TerminalChat::query()
            ->forOwner($ownerId)
            ->whereNotNull('machine_mark')
            ->whereNotNull('linked_folder')
            ->withTerminalWindow()
            ->inLinkedFolder()
            ->with('driverRun')
            ->latest('id')
            ->limit(self::CHAT_LIMIT)
            ->get();

        $decided = [];
        $skipping = [];

        foreach ($chats as $chat) {
            $program = $this->providers->ofDriver($chat->driverRun->driver)->key();
            $place = $chat->placeKey();

            if (isset($decided["{$place} {$program}"])) {
                continue;
            }

            $decided["{$place} {$program}"] = true;

            if ($chat->skipsPermissionsNow() && ! $chat->has_own_flags) {
                $skipping[$place][] = $program;
            }
        }

        return new Collection($skipping);
    }
}
