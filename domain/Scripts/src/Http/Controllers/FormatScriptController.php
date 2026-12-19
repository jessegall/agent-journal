<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Language\ScriptFormatter;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * The Format action of a script's editor: gives back the typed text in the order of a script, saving nothing.
 */
final readonly class FormatScriptController
{
    public function __construct(private PageActionResponder $responder) {}

    /**
     * The typed text formatted, sent back once with the page.
     */
    public function __invoke(ScriptRequest $request): RedirectResponse
    {
        $text = $request->string('text')->toString();

        Inertia::flash('scriptText', ScriptFormatter::format($text));

        return $this->responder->back();
    }
}
