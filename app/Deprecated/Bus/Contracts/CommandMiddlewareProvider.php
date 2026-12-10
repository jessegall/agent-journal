<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use App\Deprecated\Bus\MiddlewareDeclaration;

/**
 * A domain or module that adds middleware to the bus, for all commands, one command or one owner's commands.
 *
 * @deprecated
 */
interface CommandMiddlewareProvider
{
    /**
     * @return list<MiddlewareDeclaration>
     */
    public function commandMiddleware(): array;
}
