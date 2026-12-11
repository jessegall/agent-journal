<?php

declare(strict_types=1);

namespace Domain\Notifications\Http\Requests;

use App\Http\Requests\RecordRequest;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Models\Notification;
use Domain\Notifications\NotificationsStore;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

/**
 * The request that marks a notification read or unread: the notification the address names and its new status.
 */
final class UpdateNotificationStatusRequest extends RecordRequest
{
    /**
     * The rules the fields follow.
     *
     * @return array<string, list<string|Enum>>
     */
    public function rules(): array
    {
        $status = Rule::enum(NotificationStatus::class);

        return [
            'status' => ['required', $status],
        ];
    }

    /**
     * The update the request asks for: the notification's new status.
     */
    public function update(): UpdateNotificationData
    {
        return UpdateNotificationData::from($this->validated());
    }

    /**
     * The notification the address names; not found when it does not exist.
     */
    public function record(): Notification
    {
        return $this->store(NotificationsStore::class)->findOrFail($this->recordId());
    }

    /**
     * The route value that holds the notification's id.
     */
    protected function routeParameter(): string
    {
        return 'notification';
    }
}
