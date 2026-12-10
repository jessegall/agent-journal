<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers\Pages;

use App\Deprecated\Http\Controllers\JournalController;
use Domain\Scripts\Http\Pages\ScriptTemplates\ScriptExampleShowPage;
use Domain\Scripts\Http\Pages\ScriptTemplates\ScriptTemplateShowPage;
use Domain\Scripts\Http\Pages\ScriptTemplates\ScriptTemplatesIndexPage;
use Domain\Scripts\Http\Requests\Scripts\ScriptTemplatesRequest;
use Inertia\Response;

/**
 * @deprecated
 */
final readonly class ScriptTemplatesController extends JournalController
{
    public function index(ScriptTemplatesRequest $request): Response
    {
        return $this->renderPage(ScriptTemplatesIndexPage::class, request: $request);
    }

    public function template(ScriptTemplatesRequest $request): Response
    {
        return $this->renderPage(ScriptTemplateShowPage::class, request: $request);
    }

    public function example(ScriptTemplatesRequest $request): Response
    {
        return $this->renderPage(ScriptExampleShowPage::class, request: $request);
    }
}
