<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Shell\Classifying;
use Illuminate\Container\Attributes\Bind;

/**
 * Says whether the journal has recorded what a command does by now, from its rules or from what an agent answered.
 */
#[Bind(Classifying\KnownCommandReader::class)]
interface KnownCommandReader
{
    /**
     * Whether the actions of the command are known now.
     */
    public function isKnown(string $command): bool;
}
