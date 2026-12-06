<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\DefineSequence;

use App\Resolvers\Scripts\ScriptTemplateResolver;
use App\Scripts\Models\ScriptTemplate;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\AuthenticatedActor;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Support\SequenceScriptSnapshot;
use Illuminate\Support\Collection;

// ----------[ Resolver Scopes ]----------

#[Scoped(ScriptTemplate::class, [
    AuthenticatedActor::class,
])]

// ----------[ Class ]----------

final readonly class DefineSequenceHandler extends SequenceCommandHandler
{
    /**
     * @param  ScriptTemplateResolver<Collection<int, ScriptTemplate>>  $templates
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::COLLECTION)]
        private ScriptTemplateResolver $templates,

        // ----------[ Dependencies ]----------

        private SequenceScriptSnapshot $scripts,

    ) {}

    public function handle(DefineSequenceCommand $command): string
    {
        $scripts = $this->scripts->capture($command->steps, $this->templates->resolve());

        return Sequence::create($command->name, '', $command->steps, $command->owner(), $scripts)->getKey();
    }
}
