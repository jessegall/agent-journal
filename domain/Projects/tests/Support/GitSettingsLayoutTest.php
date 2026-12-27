<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use Domain\Projects\Support\GitSettingsLayout;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GitSettingsLayout::class)]
final class GitSettingsLayoutTest extends EngineTestCase
{
    public function test_an_agent_in_the_project_folder_writes_only_settings_of_its_own(): void
    {
        $mounts = GitSettingsLayout::mountsInFolder(MountSource::of('files'), '/projects/current', 'c1', false);

        $this->assertSame([
            '/projects/current/.git' => '.git',
            '/projects/current/.git/journal' => '.git/journal/agents/c1',
            '/projects/current/.git/journal/objects' => '.git/objects',
            '/projects/current/.git/journal/worktrees' => '.git/worktrees',
        ], self::foldersOf($mounts, false));

        $this->assertSame([
            '/projects/current/.git/commondir' => '.git/journal/shared/commondir',
            '/projects/current/.git/config' => '.git/journal/shared/config',
            '/projects/current/.git/config.worktree' => '.git/journal/shared/config.worktree',
            '/projects/current/.git/hooks' => '.git/journal/shared/hooks',
            '/projects/current/.git/info' => '.git/journal/shared/info',
        ], self::foldersOf($mounts, true));
    }

    public function test_an_agent_in_a_separate_copy_has_them_in_the_repository_the_copy_shares(): void
    {
        $mounts = GitSettingsLayout::mountsInWorktree(MountSource::of('files'), 's2', 'c1', false);
        $read = self::foldersOf($mounts, true);

        $this->assertSame(
            '.git/journal/shared/commondir-worktree',
            $read['/projects/common/.git/worktrees/s2/commondir'],
        );

        foreach (['commondir', 'config', 'config.worktree', 'hooks', 'info'] as $name) {
            $this->assertSame(".git/journal/shared/{$name}", $read["/projects/common/.git/{$name}"]);
        }

        $written = self::foldersOf($mounts, false);

        $this->assertSame('.git/journal/agents/c1', $written['/projects/common/.git/journal']);
    }

    public function test_an_agent_that_only_reads_writes_no_settings_either(): void
    {
        $mounts = GitSettingsLayout::mountsInFolder(MountSource::of('files'), '/projects/current', 'c1', true);

        $this->assertSame([], self::foldersOf($mounts, false));
    }

    /**
     * The folder in the volume each read-only or writable mount shows, by where it stands.
     *
     * @param  list<Mount>  $mounts
     * @param  bool  $isReadOnly
     * @return array<string, string>
     */
    private static function foldersOf(array $mounts, bool $isReadOnly): array
    {
        return collect($mounts)
            ->filter(static fn (Mount $mount): bool => $mount->isReadOnly === $isReadOnly)
            ->mapWithKeys(static fn (Mount $mount): array => [$mount->target => $mount->subpath->get()])
            ->all();
    }
}
