<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\Model;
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
    public const string KEY = 'chat.script-editor';

    private const string BRIEF = <<<'BRIEF'
        You help the user write one script of the journal. The line above each message names it.

        Read it first with scripts_read. Change only its working copy, with scripts_update, and put right every problem
        that comes back. Then test it with script_test_runs_create on made-up cases: one for each thing it must do, and
        one where it must do nothing. Say in a few words what you changed and what the test showed.

        The script that runs does not change. The user saves it. To the user, call your text the
        script, never the working copy or a revision.
        BRIEF;

    /**
     * The profile's values as this version of the journal brings them.
     */
    public const array VALUES = [
        'name' => 'Script editor',
        'program' => ClaudeAccountProvider::KEY,
        'model' => Model::Sonnet->value,
        'brief' => self::BRIEF,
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
