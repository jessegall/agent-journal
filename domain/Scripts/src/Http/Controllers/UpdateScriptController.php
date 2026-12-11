<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Http\Requests\UpdateScriptRequest;
use Domain\Scripts\ScriptsStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Edit action of a script's reader; a script that does not read refuses the save.
 */
final readonly class UpdateScriptController
{
    /**
     * The form field a refusal of the script shows under.
     */
    private const string SOURCE_FIELD = 'source';

    public function __construct(
        private ScriptsStore $scripts,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Saves the script as the request asks and goes back to the page, saying it is saved.
     */
    public function __invoke(UpdateScriptRequest $request): RedirectResponse
    {
        try {
            $updated = $this->scripts->update($this->current->actor(), $request->recordId(), $request->update());
        } catch (ScriptRefused $refused) {
            return $this->responder->backWithError(self::SOURCE_FIELD, $refused->getMessage());
        }

        return $this->responder->backWithNotice($updated->actionNotice());
    }
}
