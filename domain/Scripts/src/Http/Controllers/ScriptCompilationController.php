<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Scripts\Data\ScriptCompilationData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Checks the text a writer types without saving it, and gives back what it finds for the page to show.
 */
final readonly class ScriptCompilationController
{
    public function __construct(private PageActionResponder $responder) {}

    /**
     * The typed text compiled, sent back once with the page.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $text = $request->string('text')->toString();

        $compilation = ScriptCompilationData::ofSource($text);

        return $this->responder->backWithValue('scriptCompilation', $compilation->toArray());
    }
}
