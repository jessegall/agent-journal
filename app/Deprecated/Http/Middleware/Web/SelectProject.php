<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Middleware\Web;

use App\Deprecated\Access\Dtos\InboxMemberAuthority;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Http\Exceptions\ProjectUnavailable;
use App\Deprecated\Http\Pages\Projects\Resolvers\ProjectsDataResolver;
use App\Deprecated\Projects\CurrentProject;
use App\Deprecated\Projects\Data\ProjectData;
use App\Deprecated\Projects\Dtos\ProjectSelection;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use PhpOption\Option;
use Symfony\Component\HttpFoundation\Response;

/**
 * Installs the project a browser chose, named by the X-Journal-Project header or else the project query parameter;
 * with neither the owner sees All projects. A choice the browser may not make is answered as unavailable.
 *
 * @deprecated
 */
final readonly class SelectProject
{
    public const string HEADER = 'X-Journal-Project';

    public function __construct(
        private ProjectsDataResolver $projects,
        private CurrentProject $selections,
        private CurrentActor $actors,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws ProjectUnavailable
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->selectedOf($request)->forAll($this->selectSelected(...));

        return $next($request);
    }

    /**
     * The project the tab names in its header; the address never chooses one.
     *
     * @return Option<string>
     */
    private function selectedOf(Request $request): Option
    {
        return Option::fromValue($request->headers->get(self::HEADER));
    }

    /**
     * One answer for a malformed id, a project not listed and a guest choosing at all, so none says what exists.
     *
     * @throws ProjectUnavailable
     */
    private function assertChoosable(string $projectId): void
    {
        $isGuest = $this->actors->hasActor() && $this->actors->authority() instanceof InboxMemberAuthority;

        if ($this->hasUnavailableProject($isGuest, $projectId)) {
            throw ProjectUnavailable::forChoice();
        }
    }

    private function selectSelected(string $projectId): void
    {
        $this->assertChoosable($projectId);
        $this->selections->select(ProjectSelection::of($projectId));
    }

    /**
     * Whether a browser may choose the project with this id.
     */
    private function isListed(string $projectId): bool
    {
        return array_any($this->projects->resolve(), static fn (ProjectData $project) => $project->id === $projectId);
    }

    private function hasUnavailableProject(bool $isGuest, string $projectId): bool
    {
        return $isGuest || ! Str::isUlid($projectId) || ! $this->isListed($projectId);
    }
}
