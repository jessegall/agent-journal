<?php

declare(strict_types=1);

namespace Domain\Scripts\Http;

use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Enums\CreationFieldType;
use Domain\Scripts\Resources\ScriptResource;

/**
 * The Edit form of a script's reader: its name and source, filled with the script as it is.
 */
final readonly class ScriptEditForm
{
    /**
     * The word on the reader's Edit button.
     */
    public const string LABEL = 'Edit';

    /**
     * The edit form of the script.
     */
    public static function of(ScriptResource $script): CreationFormData
    {
        $title = "Edit {$script->name}";
        $url = route('scripts.update', $script->id);
        $fields = [
            new CreationFieldData('name', 'Name', CreationFieldType::Text, 'Review', $script->name),
            new CreationFieldData('source', 'Script', CreationFieldType::Multiline, 'ON PromptSubmitted', $script->source),
        ];

        return CreationFormData::of('scripts.edit', $title, $fields, 'Save', $url);
    }
}
