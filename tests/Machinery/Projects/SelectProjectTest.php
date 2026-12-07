<?php

declare(strict_types=1);

namespace Tests\Machinery\Projects;

use App\Access\Contracts\JournalAdmission;
use App\Access\Dtos\InboxMemberAuthority;
use App\Access\Dtos\OwnerAuthority;
use App\Actors\ActorReference;
use App\Actors\ActorStore;
use App\Http\Exceptions\ProjectUnavailable;
use App\Http\Middleware\Web\SelectProject;
use App\Http\Pages\Projects\Resolvers\ProjectsResolver;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\CurrentProject;
use App\Projects\Dtos\ProjectSelection;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Projects\BuildsCurrentProject;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The eight inputs of a browser's project choice: the header, the query, both agreeing, both disagreeing, a malformed
 * id, a project not listed, a guest's choice and no choice, each with its one answer.
 */
#[TestsMachinery(SelectProject::class)]
final class SelectProjectTest extends TestCase
{
    use BuildsCurrentProject;
    use RefreshHookDatabase;

    private string $listed;

    private const string UNLISTED = '01jd8x0g9m3qz6v4k2t7r5w1cd';

    private const string USER = '01jd8x0g9m3qz6v4k2t7r5w1ce';

    private ActorStore $actors;

    private CurrentProject $store;

    protected function setUp(): void
    {
        parent::setUp();

        $this->listed = $this->journal->owner()->createProject('Listed')->id;

        $this->actors = new ActorStore();
        $admission = $this->createStub(JournalAdmission::class);
        $admission->method('admits')->willReturn(true);
        $this->store = $this->currentProject($this->actors, $this->createStub(AgentProjects::class), $admission);
        $this->actors->set(ActorReference::forUser(self::USER), new OwnerAuthority('web'));
    }

    public function test_the_header_installs_its_project(): void
    {
        $this->handle([SelectProject::HEADER => $this->listed], []);

        $this->assertEquals(ProjectSelection::of($this->listed), $this->store->selection());
    }

    public function test_a_query_value_never_chooses_a_project(): void
    {
        $this->handle([], ['project' => $this->listed]);

        $this->assertEquals(ProjectSelection::all(), $this->store->selection());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function refusedChoices(): iterable
    {
        yield 'a malformed id' => ['not-a-project'];

        yield 'a project not listed' => [self::UNLISTED];
    }

    #[DataProvider('refusedChoices')]
    public function test_a_choice_the_browser_can_not_make_is_unavailable(string $projectId): void
    {
        $this->expectException(ProjectUnavailable::class);

        $this->handle([SelectProject::HEADER => $projectId], []);
    }

    public function test_a_guest_choosing_a_listed_project_is_refused_alike(): void
    {
        $this->actors->set(ActorReference::forUser(self::USER), new InboxMemberAuthority('web'));

        $this->expectException(ProjectUnavailable::class);

        $this->handle([SelectProject::HEADER => $this->listed], []);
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

        $middleware = new SelectProject($this->app->make(ProjectsResolver::class), $this->store, $this->actors);
        $middleware->handle($request, fn (): Response => new Response());
    }
}
