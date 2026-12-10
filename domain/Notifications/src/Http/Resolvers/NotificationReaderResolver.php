<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Resolvers;

use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Notifications\Http\Requests\NotificationRequest;

/**
 * The notification the address names, as the reader beside the list shows it.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class NotificationReaderResolver implements PageResolver
{
    private const string STATUS_LABEL = 'Status';

    private const string RECIPIENT_LABEL = 'Recipient';

    public function __construct(private NotificationRequest $request) {}

    /**
     * The notification's reader.
     */
    public function resolve(): RecordReaderData
    {
        $notification = $this->request->notification();

        return RecordReaderData::titled("Notification {$notification->number}")
            ->withSubtitle($notification->title)
            ->withField(self::STATUS_LABEL, $notification->status->value)
            ->withField(self::RECIPIENT_LABEL, $notification->recipient)
            ->withBody($notification->text);
    }
}
