<?php

declare(strict_types=1);

namespace Domain\Comments\Contracts;

/**
 * A record more actors work on than the one it belongs to. Those of them that are agents are notified of its comments.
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
