<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Contracts\Events;

/**
 * Where a classification fact comes from: a declared command rule at one revision, or the shell syntax itself.
 *
 * @deprecated
 */
interface FactOrigin
{
    /**
     * The origin as one short reference, such as rule:git-push@3 or syntax:redirect.
     */
    public function reference(): string;
}
