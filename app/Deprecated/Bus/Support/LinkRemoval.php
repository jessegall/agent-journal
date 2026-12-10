<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Support;

use App\Deprecated\Bus\Contracts\CommandFactCollector;
use App\Deprecated\Records\TouchingRecordLinkResolver;
use Illuminate\Database\Eloquent\Model;

/**
 * Removes the links of records deleted during a command, for the middleware that unlinks a deleted record and for a
 * record removed in its own deleting event, then runs the transaction listeners at once, so what rested on the links
 * ends before the caller reads on.
 *
 * @deprecated
 */
final readonly class LinkRemoval
{
    public function __construct(private CommandFactCollector $facts) {}

    /**
     * Removes every link to or from the given models, each raising its own fact.
     *
     * @param  list<Model>  $models
     */
    public function forgetModels(array $models): void
    {
        if ($models === []) {
            return;
        }

        $links = TouchingRecordLinkResolver::forModels($models)->resolve();

        foreach ($links as $link) {
            $link->remove();
        }

        if ($links->isNotEmpty()) {
            $this->facts->runTransactionListeners();
        }
    }
}
