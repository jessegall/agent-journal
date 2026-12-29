<?php

declare(strict_types=1);

namespace Domain\TestExtension\Support;

use App\Engine\Domains\Contracts\SwitchOffNotice;
use Domain\TestExtension\Models\Note;
use Override;

/**
 * Says how many notes are no longer shown beside the chats once the extension is off.
 */
final readonly class NotesSwitchOffNotice implements SwitchOffNotice
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lines(): array
    {
        $count = Note::query()->count();

        if ($count === 0) {
            return [];
        }

        return [trans_choice('test_extension.switch_off_notes', $count, ['count' => $count])];
    }
}
