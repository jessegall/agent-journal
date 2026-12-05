<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Http\Controllers\JournalController;
use App\Http\Pages\ScriptTemplates\ScriptExampleShowPage;
use App\Http\Pages\ScriptTemplates\ScriptTemplateShowPage;
use App\Http\Pages\ScriptTemplates\ScriptTemplatesIndexPage;
use App\Http\Requests\Scripts\ScriptTemplatesRequest;
use Inertia\Response;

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
