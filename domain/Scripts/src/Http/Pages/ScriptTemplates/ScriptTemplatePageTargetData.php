<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages\ScriptTemplates;

use App\Deprecated\Http\Pages\ListPage\Data\FormData;
use Domain\Scripts\Data\ScriptExample;
use Domain\Scripts\Data\ScriptTemplateChoice;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Scripts\Resources\ScriptTemplateResource;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The template or example a script page is about: its name, its source and what may be done with it.
 *
 * @deprecated
 */
#[TypeScript]
final class ScriptTemplatePageTargetData extends Data
{
    public function __construct(
        public readonly string $key,
        public readonly ScriptTemplateChoice|ScriptTemplateResource $template,
        public readonly string $source,
        public readonly FormData|Optional $rename = new Optional(),
        public readonly FormData|Optional $remove = new Optional(),
    ) {}

    public static function ofTemplate(ScriptTemplate $template): self
    {
        $route = ['template' => $template->id];
        $rename = FormData::forAction('rename', 'Rename template', route('scripts.rename-template', $route, false));
        $remove = FormData::forAction('remove', 'Remove template', route('scripts.remove-template', $route, false));

        return new self($template->id, $template->asResource(), $template->script_source->text, $rename, $remove);
    }

    public static function ofExample(ScriptExample $example): self
    {
        return new self($example->key, ScriptTemplateChoice::ofExample($example), $example->source);
    }
}
