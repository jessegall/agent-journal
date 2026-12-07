<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\RemoveScriptTemplate;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Support\Data\RecordIdentity;
use Domain\Scripts\Policies\ScriptTemplatePolicy;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<null>
 */
#[HandledBy(RemoveScriptTemplateHandler::class)]
#[Authorize(ScriptTemplatePolicy::class, AccessType::Delete)]
final readonly class RemoveScriptTemplateCommand extends ScriptCommand
{
    public function __construct(public RecordIdentity $template) {}
}
