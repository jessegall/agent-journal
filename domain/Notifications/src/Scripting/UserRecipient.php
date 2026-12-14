<?php

declare(strict_types=1);

namespace Domain\Notifications\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Scripting\Contracts\ScriptRecipient;
use App\Engine\Scripting\Contracts\ScriptRun;
use App\Engine\States\ContextLine;
use App\Models\User;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Override;

/**
 * The users a script can run for: the text a script sends a user becomes a notification.
 */
final readonly class UserRecipient implements ScriptRecipient
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'User';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function includes(Actor $actor): bool
    {
        return User::query()->whereKey($actor->getKey())->exists();
    }

    /**
     * A notification to the user with the text.
     */
    #[Override]
    public function send(ScriptRun $run, string $text): ContextLine|Command
    {
        $data = CreateNotificationData::from([
            'title' => __('notifications.scripting.title'),
            'text' => $text,
            'recipient' => (string) $run->valueAt(['actor', 'id']),
        ]);

        return new CreateNotificationCommand($data);
    }
}
