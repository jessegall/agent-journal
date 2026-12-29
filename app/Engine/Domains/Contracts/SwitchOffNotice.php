<?php

declare(strict_types=1);

namespace App\Engine\Domains\Contracts;

/**
 * What stops for good when a domain is switched off, in the words of that domain.
 */
interface SwitchOffNotice
{
    /**
     * One line for each part of the domain that stops; none when nothing stops.
     *
     * @return list<string>
     */
    public function lines(): array;
}
