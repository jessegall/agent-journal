<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Processes\Data\ExecutionPlan;
use App\Deprecated\Processes\Dtos\RunAdmission;
use App\Deprecated\Processes\Dtos\Support\AdmittedRunPlan;
use App\Deprecated\Processes\Dtos\WaitDecision;
use App\Deprecated\Processes\Enums\RunMode;
use App\Deprecated\Processes\Enums\RunRequestIntent;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Shell\Enums\StepType;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * Admissions for tests that store a run, of the local project unless one is named: the given plan and line, or an
 * empty plan under fixed test digests.
 */
final class TestRunAdmissionFactory
{
    public static function of(
        string|null $admissionId = null,
        RunMode $mode = RunMode::Normal,
        string|null $projectId = null,
        string|null $line = null,
        ExecutionPlan|null $plan = null,
        string $workingFolder = '',
        RunRequestIntent $intent = RunRequestIntent::ExplicitRequest,
        string|null $outcomeUserId = null,
    ): RunAdmission {
        $plan ??= ExecutionPlan::from([
            'root' => ['type' => StepType::Sequence, 'node' => 0, 'context' => 0],
            'tree_digest' => str_repeat('b', 64),
        ]);

        return new RunAdmission(
            new AdmittedRunPlan(
                $admissionId ?? bin2hex(random_bytes(8)),
                $mode,
                $plan,
                $line === null ? str_repeat('a', 64) : hash('sha256', $line),
                'rules-1',
                'policy-1',
                $workingFolder,
            ),
            $projectId ?? TestProjectFactory::local()->id,
            ShellDialect::Bash,
            WaitDecision::outsideAgentCall(),
            0,
            $intent,
            $outcomeUserId,
        );
    }
}
