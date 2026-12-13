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
}
