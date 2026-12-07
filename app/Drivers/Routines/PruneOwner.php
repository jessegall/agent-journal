<?php

declare(strict_types=1);

namespace App\Drivers\Routines;

use PhpOption\Option;

final readonly class PruneOwner
{
    public function __construct(public string $sessionId, public string $containerId, private string|null $turnId = null) {}

    /**
     * @return Option<string>
     */
    public function turnKey(): Option
    {
        return Option::fromValue($this->turnId);
    }
}
