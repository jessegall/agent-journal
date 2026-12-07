<?php

declare(strict_types=1);

namespace Domain\Scripts\Dtos;

use App\Access\Data\AccessPolicy;
use App\Actors\ActorReference;
use App\Bus\Contracts\Command;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptScenario;
use Domain\Scripts\Data\ScriptSource;

/** A checked script and the inputs its rehearsal uses. */
final readonly class ScriptTestStart
{
    /** @param list<class-string<Command<mixed>>> $admittedCommands */
    public function __construct(
        public string $sourceKey,
        public int $sourceRevision,
        public int $workingVersion,
        public ScriptSource $source,
        public CompiledScript $compiled,
        public ScriptScenario $scenario,
        public ActorReference $author,
        public array $admittedCommands,
        public AccessPolicy $access,
    ) {}
}
