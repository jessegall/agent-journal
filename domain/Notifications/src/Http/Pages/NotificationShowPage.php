<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Pages;

use App\Http\Data\ReaderFieldData;
use App\Http\Data\RecordReaderData;
use Domain\Notifications\Http\Layouts\NotificationsPageLayout;
use Domain\Notifications\Models\Notification;
use Illuminate\Http\Request;
use PhpOption\Option;
use PhpOption\Some;

/**
 * One notification beside the list. Opening it changes nothing.
 */
final class NotificationShowPage extends NotificationsPageLayout
{
    private const string STATUS_LABEL = 'Status';

    private const string RECIPIENT_LABEL = 'Recipient';

    protected function selectedKey(Request $request): string|null
    {
        return $this->notificationId($request);
    }

    protected function reader(Request $request): Option
    {
        $notification = $this->notifications->findOrFail($this->notificationId($request));
        $reader = RecordReaderData::from([
            'title' => "Notification {$notification->number}",
            'subtitle' => $notification->title,
            'fields' => $this->fieldsOf($notification),
            'body' => $notification->text,
            'sections' => [],
        ]);

        return Some::create($reader);
    }

    /**
     * The notification's status and who it is for.
     *
     * @return list<ReaderFieldData>
     */
    private function fieldsOf(Notification $notification): array
    {
        return [
            ReaderFieldData::from(['label' => self::STATUS_LABEL, 'value' => $notification->status->value]),
            ReaderFieldData::from(['label' => self::RECIPIENT_LABEL, 'value' => $notification->recipient]),
        ];
    }

    /**
     * The id of the notification in the address.
     */
    private function notificationId(Request $request): string
    {
        return (string) $request->route('notification');
    }
}
