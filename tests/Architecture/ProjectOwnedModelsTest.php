<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentProject;
use App\Models\Support\Project\ProjectMembership;
use App\Models\Support\Project\ProjectOrGlobalMembership;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\ProjectFolder;
use App\Projects\Models\ProjectWorktree;
use App\Sessions\Models\SessionProject;
use Domain\Documents\Models\LibraryEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ProjectModelList;
use Tests\Architecture\Validators\ProjectScopeUseValidator;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The one proof of project reads: every model whose table names a project reads through the project scope, the scope
 * is lifted only by the two traits' named reads, and the journal's read across every project stays on a short list.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class ProjectOwnedModelsTest extends TestCase
{
    use RefreshHookDatabase;

    private const string TRAIT_ADVICE = 'Use ProjectMembership for each model, or ProjectOrGlobalMembership when its records can be Global, so reads follow the project selection.';

    private const string LIFT_ADVICE = 'Lift the project scope only through acrossProjects() or inProject().';

    private const string ACROSS_ADVICE = 'Read one project with inProject(), or add the caller here with its reason.';

    /**
     * The models whose table names a project and that read every project on purpose, each with its reason.
     */
    private const array UNSCOPED = [
        Agent::class => 'agent lists choose their agents with inSelection, and a call finds its own agent by id',
        ProjectFolder::class => 'project_id names the project the folder backs, read by its project and by the manager\'s jobs',
        ProjectWorktree::class => 'project_id names the project the worktree checks out, read by its agent and by the manager',
        AgentProject::class => 'project_id names a project the agent works in, read by its agent across all of them',
        SessionProject::class => 'project_id names a project the session works in, read by its session across all of them',
        HostMachineFolder::class => 'project_id names the project a linked folder is, read by its owner and its computer',
        LibraryEntry::class => 'its rows come from the document and report queries, which carry the project scope',
    ];

    /**
     * The files that call acrossProjects(), each with its reason.
     */
    private const array ACROSS_PROJECTS_CALLERS = [
        'app/Models/Support/Project/ProjectMembership.php' => 'assignment cleanup reads the owners of known records',
        'app/Resolvers/Sharing/ShareResolver.php' => 'a token opens its share in any project; a public reader is in none',
        'app/Resolvers/Processes/ProcessRunResolver.php' => 'the journal\'s own work on a run, its supervisor among it, runs with no project chosen',
        'app/Records/Models/Link.php' => 'a link joins two records wherever they belong, so a group\'s links are read in every project',
    ];

    /**
     * The files the scope is lifted in by name.
     */
    private const array SCOPE_LIFTERS = ['app/Models/Support/Project/ProjectMembership.php'];

    public function test_every_model_whose_table_names_a_project_reads_through_the_project_scope(): void
    {
        $unscoped = [];

        foreach (ProjectModelList::all() as $model) {
            $table = new $model()->getTable();

            if (! Schema::hasColumn($table, 'project_id') || array_key_exists($model, self::UNSCOPED)) {
                continue;
            }

            $traits = class_uses_recursive($model);

            if (! in_array(ProjectMembership::class, $traits, true)
                && ! in_array(ProjectOrGlobalMembership::class, $traits, true)) {
                $unscoped[] = $model;
            }
        }

        $this->assertNoResults($unscoped, self::TRAIT_ADVICE);
    }

    public function test_the_project_scope_is_lifted_only_by_the_traits_named_reads(): void
    {
        $this->assertNoResults(
            $this->filesUsing(ProjectScopeUseValidator::LIFT, self::SCOPE_LIFTERS),
            self::LIFT_ADVICE,
        );
    }

    public function test_only_the_listed_callers_read_across_projects(): void
    {
        $this->assertNoResults(
            $this->filesUsing(ProjectScopeUseValidator::ACROSS, array_keys(self::ACROSS_PROJECTS_CALLERS)),
            self::ACROSS_ADVICE,
        );
    }

    /**
     * The application and domain files, by their path from the project root, that make the use, except those allowed
     * and the generated scope traits, which only name a model's scopes.
     *
     * @param  list<string>  $allowed
     * @return list<string>
     */
    private function filesUsing(string $use, array $allowed): array
    {
        $uses = ArchitectureTester::findingsByFile(
            ProjectScopeUseValidator::class,
            [app_path(), ...DomainFileReader::domainCode()],
        );
        $found = [];

        foreach ($uses as $file => $made) {
            $path = substr($file, strlen(base_path()) + 1);

            $isGeneratedScopes = str_ends_with($path, 'ResolverScopes.php');
            $isAllowed = $isGeneratedScopes || in_array($path, $allowed, true);

            if (! $isAllowed && in_array($use, $made, true)) {
                $found[] = $path;
            }
        }

        return $found;
    }
}
