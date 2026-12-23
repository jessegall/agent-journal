<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Scripts\Http\Requests\ScriptFormatRequest;
use Domain\Scripts\Language\ScriptFormatter;
use Illuminate\Http\RedirectResponse;

/**
 * The Format action of a script's editor: gives back the typed text in the order of a script, saving nothing.
 */
final readonly class FormatScriptController
{
    public function __construct(private PageActionResponder $responder) {}

    /**
     * The typed text formatted, sent back once with the page.
     */
    public function __invoke(ScriptFormatRequest $request): RedirectResponse
    {
        $text = $request->string('text')->toString();

        return $this->responder->backWithValue('scriptText', ScriptFormatter::format($text));
    }
}
