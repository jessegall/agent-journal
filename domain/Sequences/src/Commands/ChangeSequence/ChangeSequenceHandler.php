<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\ChangeSequence;

use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Resolvers\ScriptTemplateResolver;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Exceptions\SequenceChangedMeanwhile;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Resolvers\SequenceResolver;
use Domain\Sequences\Support\SequenceScriptSnapshot;
use Illuminate\Support\Collection;

/**
 * @deprecated
 */
final readonly class ChangeSequenceHandler extends SequenceCommandHandler
{
    /**
     * @param  SequenceResolver<Sequence>  $sequence
     * @param  ScriptTemplateResolver<Collection<int, ScriptTemplate>>  $templates
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private SequenceResolver $sequence,

        #[Many]
        private ScriptTemplateResolver $templates,

        // ----------[ Dependencies ]----------

        private SequenceScriptSnapshot $scripts,

    ) {}

    public function handle(ChangeSequenceCommand $command): void
    {
        $sequence = $this->sequence->byId($command->sequenceId)->resolve();

        $openedVersion = $command->openedVersion;

        $version = $sequence->version;

        if (! $this->matchesOpenedVersion($version, $openedVersion)) {
            throw SequenceChangedMeanwhile::since($openedVersion, $version);
        }

        $steps = $command->steps;

        $scripts = $this->scripts->capture($steps, $this->templates->ownedBy($command->actor())->resolve());

        $sequence->change($command->name, $sequence->summary, $steps, $scripts);
    }

    private function matchesOpenedVersion(int $version, int $openedVersion): bool
    {
        return $version === $openedVersion;
    }
}
