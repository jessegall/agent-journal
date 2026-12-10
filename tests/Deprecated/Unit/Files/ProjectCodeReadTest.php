<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Files;

use App\Deprecated\Support\Exceptions\CodeReadOutsideProject;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\ProjectCode;
use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;

/**
 * A project reader keeps its first listing or file contents for its lifetime.
 */
final class ProjectCodeReadTest extends TestCase
{
    private const string CLOSE_SOURCE = '<?php // close';

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/code-files-'.bin2hex(random_bytes(6));
        mkdir("{$this->folder}/app/Tasks/Console", 0o700, true);
        file_put_contents("{$this->folder}/app/Tasks/Console/Close.php", '<?php // close');
    }

    protected function tearDown(): void
    {
        new Filesystem()->deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_a_folder_is_listed_once_and_the_same_listing_given_again(): void
    {
        $code = ProjectCode::over($this->folder);
        $pattern = FilePath::in(RootFolder::Project, 'app/*/Console/*.php');

        $first = $code->folder($pattern);
        file_put_contents("{$this->folder}/app/Tasks/Console/Open.php", '<?php // open');
        $second = $code->folder($pattern);

        $this->assertSame($first, $second);
        $this->assertEquals([FilePath::in(RootFolder::Project, 'app/Tasks/Console/Close.php')], $second->paths());
        $this->assertSame(1, $code->readCount($pattern));
    }

    public function test_a_code_file_is_read_once(): void
    {
        $code = ProjectCode::over($this->folder);
        $file = FilePath::in(RootFolder::Project, 'app/Tasks/Console/Close.php');

        $first = $code->file($file);
        file_put_contents("{$this->folder}/app/Tasks/Console/Close.php", '<?php // changed');

        $second = $code->file($file);
        $this->assertSame([self::CLOSE_SOURCE, self::CLOSE_SOURCE], [$first, $second]);
        $this->assertSame(1, $code->readCount($file));
    }

    public function test_a_code_read_of_another_root_folder_is_refused(): void
    {
        $this->expectExceptionObject(CodeReadOutsideProject::for(RootFolder::Accounts));

        ProjectCode::over($this->folder)->folder(FilePath::in(RootFolder::Accounts, '*'));
    }
}
