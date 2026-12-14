<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Http\Responses\PageActionResponder;
use Domain\Scripts\Data\ScriptCompilationData;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Checks the text a writer types without saving it, and gives back what it finds for the page to show.
 */
final readonly class CheckScriptController
{
    public function __construct(private PageActionResponder $responder) {}

    /**
     * The typed text compiled, sent back once with the page.
     */
    public function __invoke(ScriptRequest $request): RedirectResponse
    {
        $text = $request->string('text')->toString();

        Inertia::flash('scriptCompilation', ScriptCompilationData::ofSource($text)->toArray());

        return $this->responder->back();
    }
}
