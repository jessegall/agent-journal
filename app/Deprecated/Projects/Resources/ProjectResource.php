<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Resources;

use App\Agents\Resources\ActivityEntryResource;
use App\Agents\Resources\AgentProjectResource;
use App\Agents\Resources\AgentResource;
use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Processes\Resources\OutputAssessmentResource;
use App\Deprecated\Processes\Resources\ProcessOutputResource;
use App\Deprecated\Processes\Resources\ProcessRunResource;
use App\Deprecated\Processes\Resources\ReaderProofResource;
use App\Deprecated\Processes\Resources\ReaderRevisionResource;
use App\Deprecated\Processes\Resources\ResultReceiptResource;
use App\Deprecated\Projects\Models\HostMachineFolder;
use App\Deprecated\Sessions\Resources\SessionProjectResource;
use App\Deprecated\Sharing\Resources\ShareResource;
use App\Deprecated\Shell\Resources\ClassificationRuleResource;
use App\Deprecated\Shell\Resources\EvidencePermitResource;
use App\Deprecated\Shell\Resources\EvidenceReadResource;
use App\Deprecated\Shell\Resources\ModuleRuleBundleResource;
use App\Deprecated\Shell\Resources\RuleProposalResource;
use App\Deprecated\Shell\Resources\RuleRevisionResource;
use App\Deprecated\Shell\Resources\ShellCommandClassificationResource;
use App\Deprecated\Shell\Resources\ShellRequestResource;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Projects\Resources\ProjectFolderResource;
use App\Deprecated\Projects\Resources\ProjectWorktreeResource;

/**
 * A project as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ProjectResource extends Resource
{
    /**
     * @param  Collection<int, ActivityEntryResource>  $activityEntries
     * @param  Collection<int, AgentProjectResource>  $agentProjects
     * @param  Collection<int, AgentResource>  $agents
     * @param  Collection<int, ClassificationRuleResource>  $classificationRules
     * @param  Collection<int, EvidencePermitResource>  $evidencePermits
     * @param  Collection<int, EvidenceReadResource>  $evidenceReads
     * @param  Collection<int, ProjectFolderResource>  $folders
     * @param  RelatedResource<HostMachineFolderResource>  $linkedFolder
     * @param  Collection<int, ModuleRuleBundleResource>  $moduleRuleBundles
     * @param  Collection<int, OutputAssessmentResource>  $outputAssessments
     * @param  Collection<int, ProcessOutputResource>  $processOutputs
     * @param  Collection<int, ProcessRunResource>  $processRuns
     * @param  Collection<int, ReaderProofResource>  $readerProofs
     * @param  Collection<int, ReaderRevisionResource>  $readerRevisions
     * @param  Collection<int, ProjectWorktreeResource>  $removingWorktrees
     * @param  Collection<int, ResultReceiptResource>  $resultReceipts
     * @param  Collection<int, ProjectWorktreeResource>  $retainedWorktrees
     * @param  Collection<int, RuleProposalResource>  $ruleProposals
     * @param  Collection<int, RuleRevisionResource>  $ruleRevisions
     * @param  Collection<int, SessionProjectResource>  $sessionProjects
     * @param  Collection<int, ShareResource>  $shares
     * @param  Collection<int, ShellCommandClassificationResource>  $shellCommandClassifications
     * @param  Collection<int, ShellRequestResource>  $shellRequests
     * @param  Collection<int, ProjectWorktreeResource>  $worktrees
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $key,
        public readonly string $label,
        public readonly string $folderName,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[DataCollectionOf(ActivityEntryResource::class)]
        public readonly Collection $activityEntries = new Collection(),
        #[DataCollectionOf(AgentProjectResource::class)]
        public readonly Collection $agentProjects = new Collection(),
        #[DataCollectionOf(AgentResource::class)]
        public readonly Collection $agents = new Collection(),
        #[DataCollectionOf(ClassificationRuleResource::class)]
        public readonly Collection $classificationRules = new Collection(),
        #[DataCollectionOf(EvidencePermitResource::class)]
        public readonly Collection $evidencePermits = new Collection(),
        #[DataCollectionOf(EvidenceReadResource::class)]
        public readonly Collection $evidenceReads = new Collection(),
        #[DataCollectionOf(ProjectFolderResource::class)]
        public readonly Collection $folders = new Collection(),
        #[RelatedResourceOf(HostMachineFolder::class)]
        public readonly RelatedResource $linkedFolder = new RelatedResource(),
        #[DataCollectionOf(ModuleRuleBundleResource::class)]
        public readonly Collection $moduleRuleBundles = new Collection(),
        #[DataCollectionOf(OutputAssessmentResource::class)]
        public readonly Collection $outputAssessments = new Collection(),
        #[DataCollectionOf(ProcessOutputResource::class)]
        public readonly Collection $processOutputs = new Collection(),
        #[DataCollectionOf(ProcessRunResource::class)]
        public readonly Collection $processRuns = new Collection(),
        #[DataCollectionOf(ReaderProofResource::class)]
        public readonly Collection $readerProofs = new Collection(),
        #[DataCollectionOf(ReaderRevisionResource::class)]
        public readonly Collection $readerRevisions = new Collection(),
        #[DataCollectionOf(ProjectWorktreeResource::class)]
        public readonly Collection $removingWorktrees = new Collection(),
        #[DataCollectionOf(ResultReceiptResource::class)]
        public readonly Collection $resultReceipts = new Collection(),
        #[DataCollectionOf(ProjectWorktreeResource::class)]
        public readonly Collection $retainedWorktrees = new Collection(),
        #[DataCollectionOf(RuleProposalResource::class)]
        public readonly Collection $ruleProposals = new Collection(),
        #[DataCollectionOf(RuleRevisionResource::class)]
        public readonly Collection $ruleRevisions = new Collection(),
        #[DataCollectionOf(SessionProjectResource::class)]
        public readonly Collection $sessionProjects = new Collection(),
        #[DataCollectionOf(ShareResource::class)]
        public readonly Collection $shares = new Collection(),
        #[DataCollectionOf(ShellCommandClassificationResource::class)]
        public readonly Collection $shellCommandClassifications = new Collection(),
        #[DataCollectionOf(ShellRequestResource::class)]
        public readonly Collection $shellRequests = new Collection(),
        #[DataCollectionOf(ProjectWorktreeResource::class)]
        public readonly Collection $worktrees = new Collection(),
    ) {}
}
