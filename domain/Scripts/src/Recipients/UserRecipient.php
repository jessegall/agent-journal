<?php

declare(strict_types=1);

namespace Domain\Scripts\Recipients;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Models\User;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Notifications\NotificationsDomain;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Data\ScriptDeliveryData;
use Override;

/**
 * The users a script can run for: the text a script sends a user becomes a notification.
 */
#[RequiresOptionalDomain(NotificationsDomain::class)]
final readonly class UserRecipient implements ScriptRecipient
{
    public function __construct(private NotificationsApi $notifications) {}

    #[Override]
    public static function key(): string
    {
        return 'User';
    }

    #[Override]
    public function includes(Actor $actor): bool
    {
        return User::query()->whereKey($actor->actorId())->exists();
    }

    #[Override]
    public function readsReplies(): bool
    {
        return false;
    }

    #[Override]
    public function send(string $actorId, ScriptDeliveryData $delivery, string $text): void
    {
        $this->notifications->create($delivery->scriptName->get(), $text, $actorId);
    }
}
