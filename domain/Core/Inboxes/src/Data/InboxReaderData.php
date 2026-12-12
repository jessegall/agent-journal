<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Http\Data\RecordReaderData;
use Domain\Core\Inboxes\Http\InboxFormFactory;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * An inbox as the reader beside its list shows it, built from the model.
 */
final class InboxReaderData extends RecordReaderData
{
    private const string READER_META = 'Inbox';

    /**
     * The inbox with its members; its messages scroll below it.
     */
    public static function fromInbox(Inbox $inbox): RecordReaderData
    {
        $resource = $inbox->asResource();

        return self::titled($inbox->label)
            ->withMeta(self::READER_META)
            ->withPrimaryFormAction(InboxFormFactory::WRITE, InboxFormFactory::writeForm($resource))
            ->withSecondaryFormAction(InboxFormFactory::RENAME, InboxFormFactory::renameForm($resource))
            ->withSecondaryFormAction(InboxFormFactory::DELETE, InboxFormFactory::deleteForm($resource));
    }
}
