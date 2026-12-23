<?php

declare(strict_types=1);

namespace App\Engine\Records\Contracts;

/**
 * A record more actors work on than the one it belongs to.
 */
interface HasWorkers
{
    /**
     * The ids of the actors that work on the record, the one it belongs to first.
     *
     * @return list<string>
     */
    public function workerIds(): array;
}
