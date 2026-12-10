<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

/**
 * A domain or module that has commands: it lists them, and each has its handler by name beside it in its own folder.
 *
 * @deprecated
 */
interface CommandProvider
{
    /**
     * @return list<class-string<Command<mixed>>>
     */
    public function commands(): array;
}
