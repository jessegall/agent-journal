<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * A domain that fills in contracts of other domains, each with a class of its own that is marked for the other domain
 * when that one is optional.
 */
interface ExtensionProvider
{
    /**
     * The classes that fill in the contracts of other domains.
     *
     * @return list<class-string>
     */
    public function extensions(): array;
}
