<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Files;

use App\Deprecated\Skills\Navigation\Exceptions\LinkLeavesRootFolder;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\TestCase;

/**
 * A link's target is read inside its root folder and refused when it leads out, and a link re-pointed while one FileService
 * instance lives on is followed to its new target at the next read (story 40).
 */
final class LocalFilesLinkTest extends TestCase
{
    use UsesTemporaryRootFolders;

    private const string FIRST_GENERATION = "# generation-1\n";

    private const string SECOND_GENERATION = "# generation-2\n";

    private string $skills;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skills = $this->useTemporaryFolderFor(RootFolder::ProcessOutput);

        foreach (['generation-1', 'generation-2'] as $generation) {
            mkdir("{$this->skills}/generations/{$generation}", 0o755, true);
            file_put_contents("{$this->skills}/generations/{$generation}/SKILL.md", "# {$generation}\n");
        }

        symlink("{$this->skills}/generations/generation-1", "{$this->skills}/active");
    }

    public function test_a_link_target_outside_the_root_folder_is_refused_without_naming_it(): void
    {
        $outside = sys_get_temp_dir().'/link-outside-'.bin2hex(random_bytes(6));
        mkdir($outside);
        file_put_contents("{$outside}/SKILL.md", self::FIRST_GENERATION);
        symlink($outside, "{$this->skills}/out");

        try {
            $this->files()->read(FilePath::in(RootFolder::ProcessOutput, 'out/SKILL.md'));
            $this->fail('A link out of the root folder was followed.');
        } catch (LinkLeavesRootFolder $refusal) {
            $this->assertStringNotContainsString($outside, $refusal->getMessage());
        } finally {
            unlink("{$outside}/SKILL.md");
            rmdir($outside);
        }
    }

    public function test_a_link_re_pointed_while_files_lives_on_is_followed_to_its_new_target(): void
    {
        $files = $this->files();
        $skill = FilePath::in(RootFolder::ProcessOutput, 'active/SKILL.md');

        $this->assertSame(self::FIRST_GENERATION, $files->read($skill));

        symlink("{$this->skills}/generations/generation-2", "{$this->skills}/active.next");
        rename("{$this->skills}/active.next", "{$this->skills}/active");

        $this->assertSame(self::SECOND_GENERATION, $files->read($skill));
    }

    private function files(): FileService
    {
        return $this->app->make(FileService::class);
    }
}
