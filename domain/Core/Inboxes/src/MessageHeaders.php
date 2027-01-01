<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\LightRecords;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Data\MessageHeaderData;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Gives which messages there are and who wrote them when, without what they say, so reading them opens nothing.
 *
 * @extends LightRecords<Message, MessageHeader>
 */
final readonly class MessageHeaders extends LightRecords
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function columns(): array
    {
        return ['id', 'inbox_id', 'actor_id', 'number', 'created_at', 'version', 'is_from_page', 'requests_answer'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function lightRecordOf(Model $model): MessageHeader
    {
        return MessageHeaderData::fromMessage($model);
    }
}
