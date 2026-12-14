<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;

/**
 * A request to open a menu: its key, what it is about, and the actor who opens it, taken from the signed-in request.
 */
final class MenuRequest extends JournalDto
{
    public function __construct(
        public readonly string $key,
        public readonly string $subject,
        public readonly Actor $actor,
    ) {}

    /**
     * The request of the actor to open the menu of the key about the subject.
     */
    public static function of(string $key, string $subject, Actor $actor): self
    {
        return self::from(['key' => $key, 'subject' => $subject, 'actor' => $actor]);
    }
}
