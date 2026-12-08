<?php

declare(strict_types=1);

namespace Domain\Problems\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Messages\Events\MessageRead;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Problems\Events\ProblemHandoffRead;
use Domain\Problems\Models\Problem;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;
use Generator;
use PhpOption\Option;

/**
 * Once the agent a problem was handed to reads that message, notifies the owner's pages, so the row moves from Sent to
 * looking at it; anyone else's read of it changes nothing.
 */
final readonly class NotifyProblemHandoffRead implements Listener
{
    /**
     * @param  ProblemResolver<Option<Problem>>  $problem
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Scoped(ProblemResolver::HANDED_TO, 'reader'), Scoped(ProblemResolver::WITH_MESSAGE)]
        private ProblemResolver $problem,

    ) {}

    public function handle(MessageRead $event): Generator
    {
        if ($this->problem->exists()) {
            yield new ProblemHandoffRead();
        }
    }
}
