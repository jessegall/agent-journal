<?php

declare(strict_types=1);

namespace App\Shell\Commands\IssueEvidencePermit;

use App\Access\OutputPolicy;
use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Contracts\CommandClassifier;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Contracts\CommandPermissionQuery;
use App\Processes\Concerns\IssuesEvidenceRuns;
use App\Processes\ExecutionPlanner;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Shell\Dtos\PermitLimit;
use App\Shell\Models\EvidencePermit;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\SelectedProjectScope;
use App\Support\Syntax\TreeParser;
use App\Support\Time\Contracts\VerificationTiming;

final readonly class IssueEvidencePermitHandler implements CommandHandler
{
    use IssuesEvidenceRuns;

    /**
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Scoped(new SelectedProjectScope())]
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

        $project = $this->project->resolve();

        return $this->issueEvidencePermit($project, $command->line, $command->workingFolder, $runner, $limits);
    }
}
