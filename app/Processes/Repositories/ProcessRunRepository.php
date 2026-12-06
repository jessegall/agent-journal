<?php

declare(strict_types=1);

namespace App\Processes\Repositories;

use App\Actors\ActorReference;
use App\Processes\Contracts\ProcessRunRepository as ProcessRunResolverContract;
use App\Resolvers\Processes\ProcessRunResolver;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads who opened a run of the selected project from the run's own row.
 */
final readonly class ProcessRunRepository implements ProcessRunResolverContract
{
    public function actorOf(string $runId): Option
    {
        $found = ProcessRunResolver::optionalById($runId)->resolve();

        if ($found->isEmpty() || $found->get()->actor_type === null || $found->get()->actor_id === null) {
            return None::create();
        }

        $run = $found->get();

        return Some::create(ActorReference::fromStored($run->actor_type, $run->actor_id));
    }
}
