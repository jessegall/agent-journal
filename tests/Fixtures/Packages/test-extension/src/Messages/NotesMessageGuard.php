<?php

declare(strict_types=1);

namespace Domain\TestExtension\Messages;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\AgentMessageGuard;
use Domain\TestExtension\Models\Note;
use Override;

/**
 * Keeps agents from writing while the quiet note stands. A user may always write.
 */
final readonly class NotesMessageGuard implements AgentMessageGuard
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refusalOf(string $writerId, string $inboxId): Option
    {
        return $this->quiet();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refusalToOpen(string $writerId, array $memberIds): Option
    {
        return $this->quiet();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refusalToAdd(string $writerId, string $inboxId, string $memberId): Option
    {
        return $this->quiet();
    }

    /**
     * The refusal while the quiet note stands.
     *
     * @return Option<string>
     */
    private function quiet(): Option
    {
        if (Note::query()->where('title', __('test_extension.quiet_note'))->exists()) {
            return new Some(__('test_extension.kept_quiet'));
        }

        return new None();
    }
}
