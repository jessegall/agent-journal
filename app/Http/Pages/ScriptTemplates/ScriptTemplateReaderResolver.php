<?php

declare(strict_types=1);

namespace App\Http\Pages\ScriptTemplates;

use App\Http\Pages\Resolver;
use App\Http\Requests\Scripts\ScriptTemplatesRequest;
use App\Scripts\Models\ScriptTemplate;
use App\Scripts\ScriptExampleLibrary;
use Illuminate\Support\Str;
use Spatie\LaravelData\Optional;

/**
 * @extends Resolver<ScriptTemplateReader|Optional>
 */
final class ScriptTemplateReaderResolver extends Resolver
{
    public function __construct(
        private readonly ScriptTemplatesRequest $request,
        private readonly ScriptExampleLibrary $examples,
    ) {}

    public function resolve(): ScriptTemplateReader|Optional
    {
        $key = $this->request->template();

        if ($key === '') {
            return Optional::create();
        }

        if ($this->request->showsExamples()) {
            $example = $this->examples->findByKey($key);

            if ($example === null) {
                return Optional::create();
            }

            return ScriptTemplateReader::ofExample($example);
        }

        if (! Str::isUlid($key)) {
            return Optional::create();
        }

        $template = ScriptTemplate::query()->find($key);

        if ($template === null) {
            return Optional::create();
        }

        return ScriptTemplateReader::ofTemplate($template);
    }
}
