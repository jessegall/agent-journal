<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\SaveScriptTemplate;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Policies\ScriptTemplatePolicy;
use Domain\Scripts\ScriptCommand;
use App\Support\Data\RecordIdentity;

/**
 * @extends ScriptCommand<RecordIdentity>
 */
#[RetainedActorRequestKey]
#[Authorize(ScriptTemplatePolicy::class, AccessType::Create)]
final readonly class SaveScriptTemplateCommand extends ScriptCommand
{
    public function __construct(
        public ScriptSource $source,
        public string $name,
        public string $description,
    ) {}
}
