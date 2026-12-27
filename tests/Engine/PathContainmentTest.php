<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Files\Contracts\JournalFilesystem;
use App\Engine\Publishing\Dto\PublicationPath;
use App\Engine\Publishing\Enums\PublicationRoot;
use App\Engine\Publishing\Exceptions\PublicationRefused;
use Closure;
use Domain\Plugins\Support\PackagePath;
use Domain\Toolkits\Archives\ArchiveMemberValidator;
use Domain\Toolkits\Archives\Dto\ArchiveMember;
use Domain\Toolkits\Dto\StagedFile;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Exceptions\ImageContextRefused;
use Domain\Toolkits\Images\ToolkitImageBuilder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;
use Throwable;

/**
 * Compares path acceptance at the archive, build context, plugin and publication entry points.
 */
#[WalkerTest]
final class PathContainmentTest extends EngineTestCase
{
    private string $folder;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/path-containment-'.Str::random(8);

        File::ensureDirectoryExists($this->folder);
        File::put("{$this->folder}/source", 'x');
        File::chmod("{$this->folder}/source", 0644);
    }

    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    /**
     * @param  array{bool, bool, bool, bool}  $expected
     */
    #[DataProvider('paths')]
    public function test_a_path_is_checked_by_each_caller(string $path, array $expected): void
    {
        $builder = new ToolkitImageBuilder($this->app->make(JournalFilesystem::class), "{$this->folder}/images");
        $member = new ArchiveMember($path, 1);
        $staged = new StagedFile("{$this->folder}/source", $path, '0644', hash('sha256', 'x'));

        $accepted = [
            'archive' => self::accepts(fn () => ArchiveMemberValidator::checked([$member]), ArchiveRefused::class),
            'context' => self::accepts(
                fn () => $builder->installImage('journal-path-test', 'FROM scratch', [$staged]),
                ImageContextRefused::class,
            ),
            'plugin' => PackagePath::isSafe($path),
            'publication' => self::accepts(
                fn () => PublicationPath::of(PublicationRoot::DriverHome, $path),
                PublicationRefused::class,
            ),
        ];

        $this->assertSame($expected, array_values($accepted), json_encode($accepted, JSON_THROW_ON_ERROR));
    }

    /**
     * The expected answers from archives, contexts, plugins and publications, in that order.
     *
     * @return array<string, array{string, array{bool, bool, bool, bool}}>
     */
    public static function paths(): array
    {
        $refused = [false, false, false, false];

        return [
            'regular path' => ['folder/file', [true, true, true, true]],
            'parent at the start' => ['../file', $refused],
            'parent within the path' => ['folder/../file', $refused],
            'absolute' => ['/file', $refused],
            'drive' => ['C:/file', $refused],
            'backslash' => ['folder\\file', $refused],
            'empty path' => ['', $refused],
            'empty component' => ['folder//file', $refused],
            'trailing slash' => ['folder/', $refused],
            'current directory' => ['folder/./file', $refused],
            'current directory at the start' => ['./folder/file', [true, false, false, false]],
            'null byte' => ["folder/file\0", $refused],
            'hidden name' => ['.settings/file', [true, true, false, true]],
            'git folder' => ['.git/config', [true, true, false, false]],
        ];
    }

    /**
     * Whether the caller accepted the path without its usual refusal.
     *
     * @param  Closure(): mixed  $check
     * @param  class-string<Throwable>  $refusal
     * @return bool
     */
    private static function accepts(Closure $check, string $refusal): bool
    {
        try {
            $check();
        } catch (Throwable $exception) {
            if ($exception instanceof $refusal) {
                return false;
            }

            throw $exception;
        }

        return true;
    }
}
