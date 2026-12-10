<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Deprecated\Access\Data\AccessPolicy;
use App\Deprecated\Access\Data\SessionAuthorization;
use App\Deprecated\Actors\ActorReference;
use Domain\Scripts\Data\CompiledScript;
use Domain\Scripts\Data\ScriptScenario;
use Domain\Scripts\Data\ScriptSource;

/** A checked script and the inputs its rehearsal uses. 
 * @deprecated
 */
final readonly class ScriptTestStart
{
    public function __construct(
        public string $sourceKey,
        public int $sourceRevision,
        public int $workingVersion,
        public ScriptSource $source,
        public CompiledScript $compiled,
        public ScriptScenario $scenario,
        public ActorReference $author,
        public SessionAuthorization $authorization,
        public AccessPolicy $access,
    ) {}
}
