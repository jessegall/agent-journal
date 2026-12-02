<?php

declare(strict_types=1);

namespace Tests\Unit\Projects;

use App\Access\Contracts\JournalAdmission;
use App\Access\Data\InboxMemberAuthority;
use App\Access\Data\OwnerAuthority;
use App\Actors\ActorStore;
use App\Http\Middleware\Web\SelectProject;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\CurrentProject;
use App\Projects\Data\ProjectLocationPageData;
use App\Projects\Data\ProjectSelection;
use App\Projects\Data\ProjectWorkspace;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectLocationRefused;
use App\Support\ActorReference;
use App\Support\Exceptions\ProjectUnavailable;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Projects\BuildsCurrentProject;

/**
 * The eight inputs of a browser's project choice: the header, the query, both agreeing, both disagreeing, a malformed
 * id, a project not listed, a guest's choice and no choice, each with its one answer.
 */
final class SelectProjectTest extends TestCase
{
    use BuildsCurrentProject;

    public const string LISTED = '01jd8x0g9m3qz6v4k2t7r5w1cc';

    private const string UNLISTED = '01jd8x0g9m3qz6v4k2t7r5w1cd';

    private const string USER = '01jd8x0g9m3qz6v4k2t7r5w1ce';

    private ActorStore $actors;

    private CurrentProject $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actors = new ActorStore();
        $admission = $this->createStub(JournalAdmission::class);
        $admission->method('admits')->willReturn(true);
        $this->store = $this->currentProject($this->actors, $this->createStub(AgentProjects::class), $admission);
        $this->actors->set(ActorReference::forUser(self::USER), new OwnerAuthority('web'));
    }

    /**
     * @return iterable<string, array{array<string, string>, array<string, string>}>
     */
    public static function chosenInputs(): iterable
    {
        yield 'the header' => [[SelectProject::HEADER => self::LISTED], []];

        yield 'the query' => [[], [ProjectSelection::ADDRESS_PARAMETER => self::LISTED]];

        yield 'both agreeing' => [
            [SelectProject::HEADER => self::LISTED],
            [ProjectSelection::ADDRESS_PARAMETER => self::LISTED],
        ];
    }

    /**
     * @param  array<string, string>  $headers
     * @param  array<string, string>  $query
     */
    #[DataProvider('chosenInputs')]
    public function test_a_valid_choice_installs_its_project(array $headers, array $query): void
    {
        $this->handle($headers, $query);

        $this->assertEquals(ProjectSelection::of(self::LISTED), $this->store->selection());
    }

    /**
     * @return iterable<string, array{array<string, string>, array<string, string>}>
     */
    public static function refusedInputs(): iterable
    {
        yield 'both disagreeing' => [
            [SelectProject::HEADER => self::LISTED],
            [ProjectSelection::ADDRESS_PARAMETER => self::UNLISTED],
        ];

        yield 'a malformed id' => [[SelectProject::HEADER => 'not-a-project'], []];

        yield 'a project not listed' => [[], [ProjectSelection::ADDRESS_PARAMETER => self::UNLISTED]];
    }

    /**
     * @param  array<string, string>  $headers
     * @param  array<string, string>  $query
     */
    #[DataProvider('refusedInputs')]
    public function test_a_choice_the_browser_can_not_make_is_unavailable(array $headers, array $query): void
    {
        $this->expectException(ProjectUnavailable::class);

        $this->handle($headers, $query);
    }

    public function test_a_guest_choosing_a_listed_project_is_refused_alike(): void
    {
        $this->actors->set(ActorReference::forUser(self::USER), new InboxMemberAuthority('web'));

        $this->expectException(ProjectUnavailable::class);

        $this->handle([SelectProject::HEADER => self::LISTED], []);
    }

    public function test_no_choice_leaves_the_owner_on_all_projects(): void
    {
        $this->handle([], []);

        $this->assertEquals(ProjectSelection::all(), $this->store->selection());
    }

    /**
     * @param  array<string, string>  $headers
     * @param  array<string, string>  $query
     */
    private function handle(array $headers, array $query): void
    {
        $request = Request::create('/tasks', 'GET', $query);

        foreach ($headers as $name => $value) {
            $request->headers->set($name, $value);
        }

        $middleware = new SelectProject($this->directory(), $this->store, $this->actors);
        $middleware->handle($request, fn (): Response => new Response());
    }

    private function directory(): ProjectDirectory
    {
        return new class implements ProjectDirectory
        {
            public function isListed(string $id): bool
            {
                return $id === SelectProjectTest::LISTED;
            }

            public function listed(): array
            {
                return [];
            }

            public function scratchFolderDescription(): string
            {
                return 'An empty folder for the agent.';
            }

            public function locationsOfProject(string $projectId): ProjectLocationPageData
            {
                return $this->locations('', null);
            }

            public function ownerLocations(string $search, string|null $cursor): ProjectLocationPageData
            {
                return $this->locations($search, $cursor);
            }

            public function locations(string $search, string|null $cursor): ProjectLocationPageData
            {
                return new ProjectLocationPageData([], null, 'The agent keeps its own folder.');
            }

            public function assertUsable(ProjectWorkspace $workspace): void {}

            public function ownerWorkspaceFor(
                string $sourceId,
                ProjectSourceType $sourceType,
                WorkspaceMode $mode,
            ): ProjectWorkspace {
                return $this->workspaceFor($sourceId, $sourceType, $mode);
            }

            public function workspaceFor(
                string $sourceId,
                ProjectSourceType $sourceType,
                WorkspaceMode $mode,
            ): ProjectWorkspace {
                throw ProjectLocationRefused::inaccessible();
            }
        };
    }
}
