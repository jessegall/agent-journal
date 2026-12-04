<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pages;

use App\Http\Pages\ScriptTemplates\ScriptTemplatesPage;
use App\Http\Requests\Scripts\ScriptTemplatesRequest;

final readonly class ScriptTemplatesController
{
    public const string PAGE = ScriptTemplatesPage::COMPONENT;

    public function __invoke(ScriptTemplatesRequest $request): ScriptTemplatesPage
    {
        return ScriptTemplatesPage::from(['request' => $request]);
    }
}
