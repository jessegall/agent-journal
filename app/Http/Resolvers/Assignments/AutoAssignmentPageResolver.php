<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Assignments;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\AutoAssignmentAccess;
use App\Assignments\Data\AutoAssignmentPage;
use App\Assignments\Repositories\AutoAssignmentRepository;
use App\Http\Pages\Resolver;
use App\Http\Requests\Assignments\ListAutoAssignmentsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The page of automatic assignments of the requested actor, once the current actor may read them.
 *
 * @extends Resolver<AutoAssignmentPage>
 */
#[Scoped]
final class AutoAssignmentPageResolver extends Resolver
{
    public function __construct(
        private readonly ListAutoAssignmentsRequest $request,
        private readonly CurrentActor $actors,
        private readonly AutoAssignmentAccess $access,
        private readonly AutoAssignmentRepository $assignments,
    ) {}

    protected function resolveValue(): AutoAssignmentPage
    {
        $actor = $this->request->actor();
        $this->access->assertCanRead($this->actors->actor(), $actor);
        $page = $this->assignments->listFor($actor, $this->request->page());

        return AutoAssignmentPage::of($page);
    }
}
