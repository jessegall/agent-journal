<?php

declare(strict_types=1);

namespace App\Engine\Help\Contracts;

use App\Engine\Help\HelpFolder;

/**
 * Brings help from somewhere else than the resources/help folder of a domain, such as the files of a plugin.
 */
interface HelpSource
{
    /**
     * The folders with help pages, each about one subject.
     *
     * @return list<HelpFolder>
     */
    public function folders(): array;
}
