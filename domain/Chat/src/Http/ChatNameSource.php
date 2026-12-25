<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\RecordNameData;
use App\Http\Pages\Contracts\RecordNameSource;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * Names a chat in a text, which has no number of its own.
 */
final readonly class ChatNameSource implements RecordNameSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function nameOf(RootModel $record): Option
    {
        return Option::when(
            $record instanceof Inbox,
            static fn (): RecordNameData => new RecordNameData(
                __('chat.record_name'),
                new Some(route('chats.show', $record->id)),
            ),
        );
    }
}
