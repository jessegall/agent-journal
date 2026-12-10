<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\DefineSequence;

use App\Deprecated\Support\Resolver\Attributes\Many;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Resolvers\ScriptTemplateResolver;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Support\SequenceScriptSnapshot;
use Illuminate\Support\Collection;

/**
 * @deprecated
 */
final readonly class DefineSequenceHandler extends SequenceCommandHandler
{
    /**
     * @param  ScriptTemplateResolver<Collection<int, ScriptTemplate>>  $templates
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private ScriptTemplateResolver $templates,

        // ----------[ Dependencies ]----------

        private SequenceScriptSnapshot $scripts,

    ) {}

    public function handle(DefineSequenceCommand $command): Sequence
    {
        $steps = $command->steps;

        $scripts = $this->scripts->capture($steps, $this->templates->ownedBy($command->actor())->resolve());

        return Sequence::create($command->name, '', $steps, $command->owner(), $scripts);
    }
}
