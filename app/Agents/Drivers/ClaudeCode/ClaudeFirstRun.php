<?php

declare(strict_types=1);

namespace App\Agents\Drivers\ClaudeCode;

use App\Agents\Drivers\Setup\Contracts\AccountFirstRun;
use App\Attributes\Rules\DecodesAnyJson;
use App\Files\Contracts\Files;
use App\Files\Enums\Permissions;
use App\Values\FilePath;
use stdClass;

/**
 * Claude Code's first run in an account folder: its welcome and security screens, the theme it asks for, the warning
 * of the mode every session runs in, and the question whether to trust the folder a session works in. Claude Code
 * keeps the answers in the folder's own state file, which no setting replaces, so they are written there once.
 */
final readonly class ClaudeFirstRun implements AccountFirstRun
{
    private const string STATE_FILE = '.claude.json';

    /**
     * The folder every project of a session lies in: Claude Code trusts a folder whose parent is trusted, and sees the
     * project behind /workspace by its real folder.
     */
    private const string PROJECTS_FOLDER = '/projects';

    private const string WELCOME_PASSED = 'hasCompletedOnboarding';

    private const string FOLDERS = 'projects';

    private const string FOLDER_TRUSTED = 'hasTrustDialogAccepted';

    /**
     * The theme screen asks once; an answer here skips it.
     */
    private const string THEME = 'theme';

    private const string CHOSEN_THEME = 'dark';

    /**
     * The warning of the mode every session runs in, answered once.
     */
    private const string NEVER_ASKS_ACCEPTED = 'bypassPermissionsModeAccepted';

    public function __construct(private Files $files) {}

    /**
     * The answers to every first-run screen for a session working in the folder, as the fields of the state file: a
     * start hands them to the host, which merges them into the account folder's file before Claude Code runs.
     *
     * @return array<string, mixed>
     */
    public static function answersFor(string $workFolder): array
    {
        return [
            self::WELCOME_PASSED => true,
            self::THEME => self::CHOSEN_THEME,
            self::NEVER_ASKS_ACCEPTED => true,
            self::FOLDERS => [$workFolder => [self::FOLDER_TRUSTED => true]],
        ];
    }

    /**
     * The state file in an account folder, as the process names it.
     */
    public static function stateFileIn(string $accountFolder): string
    {
        return $accountFolder.'/'.self::STATE_FILE;
    }

    /**
     * Settles the first run in the account folder its owner hands over. The state file is Claude Code's own, with
     * fields the journal does not know: it is read as objects, so every field and every empty object of it stays as
     * it was, and written only when an answer is missing, so a running session's own writes are not raced for nothing.
     */
    #[DecodesAnyJson]
    public function __invoke(FilePath $accountFolder): void
    {
        $file = $accountFolder->child(self::STATE_FILE);

        $state = $this->files->exists($file) ? json_decode(
            $this->files->read($file),
            flags: JSON_THROW_ON_ERROR,
        ) : new stdClass();

        $folders = $state->{self::FOLDERS} ?? new stdClass();
        $sessionFolder = $folders->{self::PROJECTS_FOLDER} ?? new stdClass();
        $isWelcomePassed = ($state->{self::WELCOME_PASSED} ?? false) === true;
        $isFolderTrusted = ($sessionFolder->{self::FOLDER_TRUSTED} ?? false) === true;
        $isThemeChosen = isset($state->{self::THEME});
        $isModeAccepted = ($state->{self::NEVER_ASKS_ACCEPTED} ?? false) === true;

        if ($isWelcomePassed && $isFolderTrusted && $isThemeChosen && $isModeAccepted) {
            return;
        }

        $state->{self::THEME} ??= self::CHOSEN_THEME;
        $state->{self::NEVER_ASKS_ACCEPTED} = true;

        $sessionFolder->{self::FOLDER_TRUSTED} = true;
        $folders->{self::PROJECTS_FOLDER} = $sessionFolder;
        $state->{self::FOLDERS} = $folders;
        $state->{self::WELCOME_PASSED} = true;

        $this->files->write(
            $file,
            json_encode($state, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            Permissions::OwnerOnly,
        );
    }
}
