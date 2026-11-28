<?php

declare(strict_types=1);

namespace Tests\Unit\Drivers;

use App\Agents\ContainerManifest;
use App\Agents\Drivers\ClaudeCode\ClaudeFirstRun;
use App\Files\Contracts\Files;
use App\Files\Enums\Permissions;
use App\Files\Enums\Place;
use App\Values\FilePath;
use Tests\TestCase;

/**
 * An account folder's Claude Code state answers every first-run screen, so no session opens on one: onboarding done,
 * a theme chosen, the never-asks mode accepted and the work folder trusted, keeping the fields it already had.
 */
final class ClaudeFirstRunTest extends TestCase
{
    public function test_the_state_file_answers_every_first_run_screen_and_keeps_its_own_fields(): void
    {
        $files = $this->app->make(Files::class);
        $folder = FilePath::in(Place::Temporary, 'claude-first-run-'.bin2hex(random_bytes(4)));
        $files->makeFolder($folder, Permissions::Shared);
        $files->write($folder->child('.claude.json'), '{"oauthAccount":{"emailAddress":"a@b.c"}}');

        $this->app->make(ClaudeFirstRun::class)($folder);

        $state = json_decode($files->read($folder->child('.claude.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(
            [true, 'dark', true, true, 'a@b.c'],
            [
                $state['hasCompletedOnboarding'],
                $state['theme'],
                $state['bypassPermissionsModeAccepted'],
                $state['projects'][ContainerManifest::WORKDIR]['hasTrustDialogAccepted'],
                $state['oauthAccount']['emailAddress'],
            ],
        );
    }
}
