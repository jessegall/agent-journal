<?php

declare(strict_types=1);

namespace App\Records;

use App\Bus\Contracts\CommandFacts;
use App\Bus\Results\ResultFrames;
use App\Records\Events\LinksRemoved;
use App\Records\Models\Link;
use App\Support\BoundedReadBuilder;
use Illuminate\Database\Eloquent\Model;

/**
 * Removes links one at a time and notifies LinksRemoved with their ids through the command's ordered stream, then runs
 * its transaction listeners at once, so what rested on the links ends before the caller reads on, outside a command too.
 */
final readonly class LinkRemoval
{
    public function __construct(private CommandFacts $facts, private ResultFrames $replies) {}

    /**
     * Removes every link to or from the given models, which are about to be deleted.
     *
     * @param  list<Model>  $models
     */
    public function forgetModels(array $models): void
    {
        $removed = [];

        foreach ($models as $model) {
            array_push($removed, ...$this->removeAll(Link::query()->touching($model)));
        }

        $this->announce($removed);
    }

    /**
     * Removes the link between the two models, in either direction.
     */
    public function removeBetween(Model $first, Model $second): void
    {
        $this->announce($this->removeAll(Link::query()->between($first, $second)));
    }

    /**
     * @param  BoundedReadBuilder<Link>  $query
     * @return list<string>
     */
    private function removeAll(BoundedReadBuilder $query): array
    {
        $links = $query->get();

        $removedIds = $links->map(function (Link $link): string {
            $link->remove();

            return $link->id;
        });

        return array_values($removedIds->all());
    }

    /**
     * @param  list<string>  $ids
     */
    private function announce(array $ids): void
    {
        if ($ids === []) {
            return;
        }

        $this->replies->afterCommit(new LinksRemoved($ids));
        $this->facts->runTransactionListeners();
    }
}
