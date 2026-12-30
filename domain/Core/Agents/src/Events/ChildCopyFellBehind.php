<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * The copy of a child agent misses commits that changed files it changed too.
 */
final readonly class ChildCopyFellBehind implements BusMessage
{
    public function __construct(public string $parentActorId, public string $source, public string $text) {}
}
