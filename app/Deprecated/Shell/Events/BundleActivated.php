<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\Shell\Contracts\Events\ActiveRuleChange;
use App\Deprecated\Shell\Models\ModuleRuleBundle;
use App\Deprecated\Shell\Events\ShellEvent;

/**
 * A project owner activated a module's rule bundle at one digest; raised after the change is committed.
 *
 * @deprecated
 */
final readonly class BundleActivated implements ActiveRuleChange, ShellEvent
{
    public function __construct(public string $projectId, public string $module, public string $digest) {}

    public static function forApproval(ModuleRuleBundle $approval): self
    {
        return new self($approval->project_id, $approval->module, $approval->digest);
    }

    public function staleReason(): string
    {
        return "rule-revision-changed: the rules of {$this->module} were activated; explain the line again.";
    }
}
