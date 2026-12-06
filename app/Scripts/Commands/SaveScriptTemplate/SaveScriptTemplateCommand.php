<?php

declare(strict_types=1);

namespace App\Scripts\Commands\SaveScriptTemplate;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Policies\ScriptTemplatePolicy;
use App\Scripts\ScriptCommand;
use App\Support\Data\RecordIdentity;

/**
 * @extends ScriptCommand<RecordIdentity>
 */
#[RetainedActorRequestKey]
#[Authorize(ScriptTemplatePolicy::class, AccessType::Create)]
final readonly class SaveScriptTemplateCommand extends ScriptCommand
{
    public function __construct(
        public string $name,
        public string $description,
        public ScriptSource $source,
    ) {}
}
