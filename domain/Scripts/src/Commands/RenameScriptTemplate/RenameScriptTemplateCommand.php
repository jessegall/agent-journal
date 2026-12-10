<?php

declare(strict_types=1);

namespace Domain\Scripts\Commands\RenameScriptTemplate;

use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Scripts\ScriptCommand;

/**
 * @extends ScriptCommand<null>
 *
 * @deprecated
 */
final readonly class RenameScriptTemplateCommand extends ScriptCommand
{
    public function __construct(public RecordIdentity $template, public string $name) {}
}
