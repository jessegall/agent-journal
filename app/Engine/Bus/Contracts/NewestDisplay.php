<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

use App\Engine\Options\Option;

/**
 * A display-only listener that shows how something stands now, so of several events handled in one go the last one is
 * enough.
 */
interface NewestDisplay
{
    /**
     * The name of what the event changes on a page; none when it changes nothing there.
     *
     * @param  object  $event
     * @return Option<string>
     */
    public static function shownBy(object $event): Option;
}
