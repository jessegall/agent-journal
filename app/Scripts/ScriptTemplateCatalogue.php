<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Resolvers\Scripts\ScriptTemplateResolver;
use App\Scripts\Data\ScriptSource;
use Illuminate\Support\Str;

final readonly class ScriptTemplateCatalogue
{
    public function __construct(private ScriptExampleLibrary $examples) {}

    public function sourceFor(string $id): ScriptSource
    {
        if (Str::isUlid($id)) {
            $template = ScriptTemplateResolver::ofId($id)->refusing(ProfileDraftRefused::templateMissing())->one()->resolve();

            return $template->script_source;
        }

        $example = $this->examples->findByKey($id) ?? throw ProfileDraftRefused::templateMissing();

        return ScriptSource::from(['text' => $example->source]);
    }
}
