<?php

declare(strict_types=1);

namespace Domain\Notifications\Contracts;

use App\Engine\Domains\Contracts\DomainApi;
use Domain\Notifications\NotificationsApi;
use Illuminate\Container\Attributes\Bind;

/**
 * The notifications as other domains send them.
 */
#[Bind(NotificationsApi::class)]
interface Notifications extends DomainApi
{
    /**
     * Creates a notification for the actor.
     */
    public function create(string $title, string $text, string $recipientId): void;
}
