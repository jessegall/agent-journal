<?php

declare(strict_types=1);

namespace App\Messages;

/**
 * The messages a reader is shown at once, by inbox and then by number.
 *
 * @deprecated
 */
final readonly class ShownMessageList
{
    /**
     * @param  list<ShownMessage>  $messages
     */
    public function __construct(public array $messages) {}
}
