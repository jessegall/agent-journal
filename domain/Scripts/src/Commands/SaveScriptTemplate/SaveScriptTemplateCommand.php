<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\SaveScriptTemplate;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Support\Data\RecordIdentity;
use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Policies\ScriptTemplatePolicy;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<RecordIdentity>
 */
#[RetainedActorRequestKey]
#[HandledBy(SaveScriptTemplateHandler::class)]
#[Authorize(ScriptTemplatePolicy::class, AccessType::Create)]
final readonly class SaveScriptTemplateCommand extends ScriptCommand
{
    public function __construct(
        public ScriptSource $source,
        public string $name,
        public string $description,
    ) {}
}
