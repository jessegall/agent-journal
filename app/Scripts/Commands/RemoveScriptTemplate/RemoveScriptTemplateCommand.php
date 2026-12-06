<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RemoveScriptTemplate;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Scripts\Policies\ScriptTemplatePolicy;
use App\Scripts\ScriptCommand;
use App\Support\Data\RecordIdentity;

/**
 * @extends ScriptCommand<null>
 */
#[Authorize(ScriptTemplatePolicy::class, AccessType::Delete)]
final readonly class RemoveScriptTemplateCommand extends ScriptCommand
{
    public function __construct(public RecordIdentity $template) {}
}
