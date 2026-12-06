<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\ChangeSequence;

use App\Resolvers\Scripts\ScriptTemplateResolver;
use App\Scripts\Models\ScriptTemplate;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\AuthenticatedActor;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Exceptions\SequenceChangedMeanwhile;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Resolvers\SequenceResolver;
use Domain\Sequences\Support\SequenceScriptSnapshot;
use Illuminate\Support\Collection;

// ----------[ Resolver Scopes ]----------

#[Scoped(Sequence::class, [
    new IdScope(new EntryValue('command.sequenceId')),
])]

#[Scoped(ScriptTemplate::class, [
    AuthenticatedActor::class,
])]

// ----------[ Class ]----------

final readonly class ChangeSequenceHandler extends SequenceCommandHandler
{
    /**
     * @param  SequenceResolver<Sequence>  $sequence
     * @param  ScriptTemplateResolver<Collection<int, ScriptTemplate>>  $templates
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private SequenceResolver $sequence,

        #[ResolvesAs(ModelResolver::COLLECTION)]
        private ScriptTemplateResolver $templates,

        // ----------[ Dependencies ]----------

        private SequenceScriptSnapshot $scripts,

    ) {}

    public function handle(ChangeSequenceCommand $command): void
    {
        $sequence = $this->sequence->resolve();

        if ($sequence->version !== $command->openedVersion) {
            throw SequenceChangedMeanwhile::since($command->openedVersion, $sequence->version);
        }

        $scripts = $this->scripts->capture($command->steps, $this->templates->resolve());
        $sequence->change($command->name, $sequence->summary, $command->steps, $scripts);
    }
}
