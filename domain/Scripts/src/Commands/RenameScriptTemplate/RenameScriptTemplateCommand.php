<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\RenameScriptTemplate;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Scripts\Policies\ScriptTemplatePolicy;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<null>
 */
#[HandledBy(RenameScriptTemplateHandler::class)]
#[Authorize(ScriptTemplatePolicy::class, AccessType::Edit)]
final readonly class RenameScriptTemplateCommand extends ScriptCommand
{
    public function __construct(public RecordIdentity $template, public string $name) {}
}
