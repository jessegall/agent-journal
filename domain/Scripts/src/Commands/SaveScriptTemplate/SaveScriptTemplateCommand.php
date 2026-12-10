<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\SaveScriptTemplate;

use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<RecordIdentity>
 *
 * @deprecated
 */
#[RetainedActorRequestKey]
final readonly class SaveScriptTemplateCommand extends ScriptCommand
{
    public function __construct(
        public ScriptSource $source,
        public string $name,
        public string $description,
    ) {}
}
