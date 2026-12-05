<?php

declare(strict_types=1);

namespace App\Scripts;

use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Scripts\Data\ScriptSource;
use App\Scripts\Models\ScriptTemplate;
use Illuminate\Support\Str;

final readonly class ScriptTemplates
{
    public function __construct(private ScriptExampleLibrary $examples) {}

    public function sourceFor(string $id): ScriptSource
    {
        if (Str::isUlid($id)) {
            $template = ScriptTemplate::query()->whereKey($id)->firstOr(
                ProfileDraftRefused::throwing()->templateMissing(),
            );

            return $template->script_source;
        }

        $example = $this->examples->findByKey($id) ?? throw ProfileDraftRefused::templateMissing();

        return ScriptSource::from(['text' => $example->source]);
    }
}
