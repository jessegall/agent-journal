<?php

declare(strict_types=1);

namespace Domain\Problems\Listeners;

use App\Bus\Contracts\Events\Listener;
use App\Messages\Events\MessageRead;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Problems\Events\ProblemHandoffRead;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\ProblemResolver;
use Generator;

/**
 * Once the agent a problem was handed to reads that message, notifies the owner's pages, so the row moves from Sent to
 * looking at it; anyone else's read of it changes nothing.
 */
final readonly class NotifyProblemHandoffRead implements Listener
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProblemResolver $problem,

    ) {}

    public function handle(MessageRead $event): Generator
    {
        if ($this->problem->isHandoffMessage($event->reader, $event->messageId)->resolve()) {
            yield new ProblemHandoffRead();
        }
    }
}
