<?php

declare(strict_types=1);

namespace Domain\Sequences\Commands\ChangeSequence;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\AuthenticatedActor;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Resolvers\ScriptTemplateResolver;
use Domain\Sequences\Commands\Support\SequenceCommandHandler;
use Domain\Sequences\Exceptions\SequenceChangedMeanwhile;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Resolvers\SequenceResolver;
use Domain\Sequences\Support\SequenceScriptSnapshot;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(ScriptTemplate::class, [AuthenticatedActor::class])]

final readonly class ChangeSequenceHandler extends SequenceCommandHandler
{
    /**
     * @param  SequenceResolver<Sequence>  $sequence
     * @param  ScriptTemplateResolver<Collection<int, ScriptTemplate>>  $templates
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private SequenceResolver $sequence,

        #[Resolve(Resolve::COLLECTION)]
        private ScriptTemplateResolver $templates,

        // ----------[ Dependencies ]----------

        private SequenceScriptSnapshot $scripts,

    ) {}

    public function handle(ChangeSequenceCommand $command): void
    {
        $sequence = $this->sequence->resolve();

        $openedVersion = $command->openedVersion;

        $version = $sequence->version;

        if (! self::matchesOpenedVersion($version, $openedVersion)) {
            throw SequenceChangedMeanwhile::since($openedVersion, $version);
        }

        $steps = $command->steps;

        $scripts = $this->scripts->capture($steps, $this->templates->resolve());

        $sequence->change($command->name, $sequence->summary, $steps, $scripts);
    }

    private static function matchesOpenedVersion(int $version, int $openedVersion): bool
    {
        return $version === $openedVersion;
    }
}
