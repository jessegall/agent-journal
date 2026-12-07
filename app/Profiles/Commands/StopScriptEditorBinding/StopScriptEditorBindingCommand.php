<?php

declare(strict_types=1);

namespace App\Profiles\Commands\StopScriptEditorBinding;

use App\Profiles\ProfileCommand;

/**
 * Stops one script editor binding. Only the script editor commands that stop an editor run it.
 *
 * @extends ProfileCommand<null>
 */
final readonly class StopScriptEditorBindingCommand extends ProfileCommand
{
    public function __construct(public string $scriptEditorBindingId) {}
}
