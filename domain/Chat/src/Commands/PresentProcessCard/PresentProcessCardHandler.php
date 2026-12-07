<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PresentProcessCard;

use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Processes\Models\ProcessRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Models\ProcessCard;
use Domain\Chat\Resolvers\ProcessCardResolver;

// ----------[ Scopes ]----------

#[Scoped(ProcessRun::class, [new PredicateScope('acrossActors'), new PredicateScope('acrossProjects')])]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::Application, 'fact delivery')]

/**
 * Shows the run's card as the given presentation, with what the run holds now.
 */
final readonly class PresentProcessCardHandler extends ChatCommandHandler
{
    /**
     * @param  ProcessCardResolver<ProcessCard>  $card
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('runId'), Lock]
        private ProcessCardResolver $card,

        #[Bind]
        private ProcessRunResolver $run,

    ) {}

    public function handle(PresentProcessCardCommand $command): void
    {
        $this->card->resolve()->present($this->run->resolve(), $command->next);
    }
}
