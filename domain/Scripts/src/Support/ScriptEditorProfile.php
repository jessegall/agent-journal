<?php

declare(strict_types=1);

namespace Domain\Scripts\Support;

use App\Engine\Drivers\Enums\ToolType;

/**
 * The hidden profile of the agent beside the script editor: it reads, changes and tests one script through the journal's
 * tools, and nothing else.
 */
final readonly class ScriptEditorProfile
{
    /**
     * The key the profile is found by.
     */
    public const string KEY = 'scripts.script-editor';

    /**
     * The profile's values as this version of the journal brings them; the chat adds what its agent runs.
     *
     * @return array<string, mixed>
     */
    public static function values(): array
    {
        return [
            'name' => __('scripts.script_editor_profile.values.name'),
            'brief' => __('scripts.script_editor_profile.brief'),
            'access' => [
                'tools' => [
                    ToolType::Read,
                ],
                'journalTools' => [
                    'scripts_read',
                    'scripts_update',
                    'script_test_runs_create',
                ],
            ],
        ];
    }
}
