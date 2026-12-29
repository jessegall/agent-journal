<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A package of several domains that a user installs, switches and uninstalls under one name.
 */
interface Extension
{
    /**
     * The extension's name as users read it.
     */
    public function title(): string;

    /**
     * The domain classes it is made of.
     *
     * @return list<class-string<Domain>>
     */
    public function domains(): array;
}
