<?php

declare(strict_types=1);

namespace App\Shell\Commands\ApproveRuleBundle;

use App\Projects\Dtos\ProjectSelection;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Processes\Policies\ProcessPolicy;
use App\Shell\ShellCommand;
use App\Support\Data\RecordIdentity;

/**
 * A project owner activates one installed module's rule bundle at the exact version and digest they reviewed.
 *
 * @extends ShellCommand<RecordIdentity>
 */
#[HandledBy(ApproveRuleBundleHandler::class)]
#[Authorize(ProcessPolicy::class, AccessType::AdministerProcesses)]
final readonly class ApproveRuleBundleCommand extends ShellCommand
{
    public function __construct(public string $module, public string $version, public string $digest, public ProjectSelection $projects) {}
}
