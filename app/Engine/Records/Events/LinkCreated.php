<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

/**
 * Two records were linked.
 */
final readonly class LinkCreated implements LinkEvent
{
    public function __construct(public string $linkId, public string $source, public string $target) {}
}
