<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Options\Option;

/**
 * The page a process opens at when its run has a subject with a page.
 */
interface ProcessAddress
{
    /**
     * The process address, when its run's subject can show it.
     *
     * @return Option<string>
     */
    public function addressOf(string $subject, string $processId): Option;
}
