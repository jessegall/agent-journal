<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\ApproveRuleBundle;

use App\Deprecated\Shell\ShellCommand;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A project owner activates one installed module's rule bundle at the exact version and digest they reviewed.
 *
 * @extends ShellCommand<RecordIdentity>
 *
 * @deprecated
 */
final readonly class ApproveRuleBundleCommand extends ShellCommand
{
    public function __construct(public string $module, public string $version, public string $digest, public string $projectSelectionKey) {}
}
