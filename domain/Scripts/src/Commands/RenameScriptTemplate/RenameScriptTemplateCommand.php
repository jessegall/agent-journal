<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\RenameScriptTemplate;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Support\Data\RecordIdentity;
use Domain\Scripts\Policies\ScriptTemplatePolicy;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<null>
 */
#[Authorize(ScriptTemplatePolicy::class, AccessType::Update)]
final readonly class RenameScriptTemplateCommand extends ScriptCommand
{
    public function __construct(public RecordIdentity $template, public string $name) {}
}
