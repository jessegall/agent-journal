<?php

declare(strict_types=1);

namespace Domain\Notifications\Contracts;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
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
     * Creates a notification for the actor; nothing when the actor was told of the occurrence before.
     *
     * @param  string  $title
     * @param  string  $text
     * @param  string  $recipientId
     * @param  Option<string>  $occurrence  what it tells of
     */
    public function create(string $title, string $text, string $recipientId, Option $occurrence = new None()): void;
}
