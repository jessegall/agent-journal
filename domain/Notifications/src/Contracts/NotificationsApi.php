<?php

declare(strict_types=1);

namespace Domain\Notifications\Contracts;

use App\Engine\Domains\Contracts\DomainApi;
use Domain\Notifications;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * The notifications as other domains send them.
 */
#[Scoped]
#[Bind(Notifications\NotificationsApi::class)]
interface NotificationsApi extends DomainApi
{
    /**
     * Creates a notification for the actor.
     */
    public function create(string $title, string $text, string $recipientId): void;
}
