<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Http\Requests\CreateSkillRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Creates the skill the page's creation form describes, and goes back to the page.
 */
final readonly class CreateSkillController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Creates the skill and goes back with a notice.
     */
    public function __invoke(CreateSkillRequest $request): RedirectResponse
    {
        $authenticatedActorId = $this->current->actor()->getKey();
        $this->commands->dispatch(new CreateSkillCommand($authenticatedActorId, $request->skill()));

        return $this->responder->backWithNotice('Skill created.');
    }
}
