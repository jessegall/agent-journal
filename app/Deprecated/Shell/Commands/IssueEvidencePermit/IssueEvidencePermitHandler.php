<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\IssueEvidencePermit;

use App\Deprecated\Access\OutputPolicy;
use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Bus\Contracts\CommandClassifier;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Contracts\CommandPermissionQuery;
use App\Deprecated\Processes\Concerns\IssuesEvidenceRuns;
use App\Deprecated\Processes\ExecutionPlanner;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Shell\Dtos\PermitLimit;
use App\Deprecated\Shell\Models\EvidencePermit;
use App\Deprecated\Support\Syntax\TreeParser;
use App\Deprecated\Support\Time\Contracts\VerificationTiming;
use App\Deprecated\Shell\Commands\IssueEvidencePermit\IssueEvidencePermitCommand;

/**
 * @deprecated
 */
final readonly class IssueEvidencePermitHandler implements CommandHandler
{
    use IssuesEvidenceRuns;

    /**
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ProjectResolver $project,

        // ----------[ Dependencies ]----------

        private TreeParser $syntax,
        private CommandClassifier $classifier,
        private ExecutionPlanner $planner,
        private OutputPolicy $outputPolicy,
        private CommandPermissionQuery $commandPermissions,
        private VerificationTiming $verificationTiming,
        private AgentTextRenderer $texts,

    ) {}

    public function handle(IssueEvidencePermitCommand $command): EvidencePermit
    {
        $runner = $command->runner;

        $limits = new PermitLimit($command->byteCap, $command->secondsCap, $command->minutesValid);

        $project = $this->project->selectedBy($command->projectSelectionKey)->resolve();

        return $this->issueEvidencePermit($project, $command->line, $command->workingFolder, $runner, $limits);
    }
}
