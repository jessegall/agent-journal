<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\RenameScriptTemplate;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Scripts\Policies\ScriptTemplatePolicy;
use Domain\Scripts\ScriptCommand;
use App\Support\Data\RecordIdentity;

/**
 * @extends ScriptCommand<null>
 */
#[Authorize(ScriptTemplatePolicy::class, AccessType::Edit)]
final readonly class RenameScriptTemplateCommand extends ScriptCommand
{
    public function __construct(public RecordIdentity $template, public string $name) {}
}
