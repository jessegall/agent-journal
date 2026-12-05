<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Http\Pages\ScriptTemplates\ScriptExampleShowPage;
use App\Http\Pages\ScriptTemplates\ScriptTemplateShowPage;
use App\Http\Pages\ScriptTemplates\ScriptTemplatesIndexPage;
use App\Http\Requests\Scripts\ScriptTemplatesRequest;

final readonly class ScriptTemplatesController
{
    public function index(ScriptTemplatesRequest $request): ScriptTemplatesIndexPage
    {
        return ScriptTemplatesIndexPage::from(['request' => $request]);
    }

    public function template(ScriptTemplatesRequest $request): ScriptTemplateShowPage
    {
        return ScriptTemplateShowPage::from(['request' => $request]);
    }

    public function example(ScriptTemplatesRequest $request): ScriptExampleShowPage
    {
        return ScriptExampleShowPage::from(['request' => $request]);
    }
}
