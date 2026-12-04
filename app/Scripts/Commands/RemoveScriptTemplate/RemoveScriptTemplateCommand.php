<?php

declare(strict_types=1);

namespace App\Scripts\Commands\RemoveScriptTemplate;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Scripts\Policies\ScriptTemplatePolicy;
use App\Support\Data\RecordIdentity;

/**
 * @extends Command<null>
 */
#[Authorize(ScriptTemplatePolicy::class, AccessType::Delete)]
final readonly class RemoveScriptTemplateCommand extends Command
{
    public function __construct(public RecordIdentity $template) {}
}
