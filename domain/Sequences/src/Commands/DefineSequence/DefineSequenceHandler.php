<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\DefineSequence;

use Domain\Scripts\Resolvers\ScriptTemplateResolver;
use Domain\Scripts\Models\ScriptTemplate;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\AuthenticatedActor;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Support\SequenceScriptSnapshot;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(ScriptTemplate::class, [AuthenticatedActor::class])]

final readonly class DefineSequenceHandler extends SequenceCommandHandler
{
    /**
     * @param  ScriptTemplateResolver<Collection<int, ScriptTemplate>>  $templates
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private ScriptTemplateResolver $templates,

        // ----------[ Dependencies ]----------

        private SequenceScriptSnapshot $scripts,

    ) {}

    public function handle(DefineSequenceCommand $command): Sequence
    {
        $steps = $command->steps;

        $scripts = $this->scripts->capture($steps, $this->templates->resolve());

        return Sequence::create($command->name, '', $steps, $command->owner(), $scripts);
    }
}
