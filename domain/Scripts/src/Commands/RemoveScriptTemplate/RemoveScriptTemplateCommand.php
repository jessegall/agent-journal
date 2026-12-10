<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\RemoveScriptTemplate;

use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<null>
 *
 * @deprecated
 */
final readonly class RemoveScriptTemplateCommand extends ScriptCommand
{
    public function __construct(public RecordIdentity $template) {}
}
