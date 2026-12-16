<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Archives;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Archives\ArchiveReaderResolver;
use Domain\Toolkits\Archives\Dto\ArchiveMember;
use Domain\Toolkits\Archives\TarReader;
use Domain\Toolkits\Archives\ZipReader;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Tests\Support\MakesArchives;
use PHPUnit\Framework\Attributes\DataProvider;

#[Tests(ZipReader::class)]
#[Tests(TarReader::class)]
#[Tests(ArchiveReaderResolver::class)]
final class ArchiveReaderResolverTest extends EngineTestCase
{
    use MakesArchives;

    #[DataProvider('formats')]
    public function test_one_file_is_taken_out_of_an_archive_and_the_rest_is_only_listed(string $format): void
    {
        $long = str_repeat('deep/', 30).'tool';
        $archive = $this->archiveOf($format, ['README.md' => 'Read me.', $long => str_repeat('x', 1300)]);
        $reader = $this->readers()->readerOf($archive);

        $this->assertSame(['README.md', $long], array_column($reader->members($archive), 'path'));

        $reader->extract($archive, $long, "{$archive}.out");

        $this->assertSame(str_repeat('x', 1300), file_get_contents("{$archive}.out"));
    }

    #[DataProvider('outsidePaths')]
    public function test_an_archive_with_a_path_outside_itself_is_refused_by_that_path(string $format, string $path): void
    {
        $archive = $this->archiveOf($format, ['tool' => 'fine', $path => 'bad']);

        $this->expectExceptionObject(ArchiveRefused::outside($path));

        $this->readers()->readerOf($archive)->members($archive);
    }

    #[DataProvider('formats')]
    public function test_a_file_that_is_not_in_the_archive_is_refused_with_what_it_holds(string $format): void
    {
        $archive = $this->archiveOf($format, ['tool' => 'fine']);

        $this->expectExceptionObject(ArchiveRefused::missing('other', [ArchiveMember::from([
            'path' => 'tool',
            'bytes' => 4,
        ])]));

        $this->readers()->readerOf($archive)->extract($archive, 'other', "{$archive}.out");
    }

    public function test_a_link_in_an_archive_is_no_file_to_take(): void
    {
        $archive = $this->tarOf(['tool' => 'fine'], ['passwd' => '/etc/passwd']);

        $this->assertSame(['tool'], array_column($this->readers()->readerOf($archive)->members($archive), 'path'));
    }

    public function test_a_damaged_archive_and_another_file_are_refused(): void
    {
        $damaged = $this->archivePath('tar.gz');
        $page = $this->archivePath('html');

        file_put_contents($damaged, gzencode(str_repeat('no tar header ', 100)));
        file_put_contents($page, '<!doctype html>');

        $this->assertThrows(fn () => $this->readers()->readerOf($damaged)->members($damaged), ArchiveRefused::class);
        $this->assertThrows(fn () => $this->readers()->readerOf($page), ArchiveRefused::class);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function formats(): array
    {
        return [
            'zip' => [
                'zip',
            ],
            'tar.gz' => [
                'tar.gz',
            ],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function outsidePaths(): array
    {
        return [
            'a step up in a tar' => [
                'tar.gz',
                '../../usr/bin/tool',
            ],
            'a step up in a zip' => [
                'zip',
                'bin/../../tool',
            ],
            'from the root' => [
                'tar.gz',
                '/usr/bin/tool',
            ],
            'a drive' => [
                'zip',
                'C:/tool',
            ],
            'a backslash' => [
                'tar.gz',
                'bin\\tool',
            ],
        ];
    }

    /**
     * An archive of the format with the files.
     *
     * @param  string  $format
     * @param  array<string, string>  $files
     * @return string
     */
    private function archiveOf(string $format, array $files): string
    {
        if ($format === 'zip') {
            return $this->zipOf($files);
        }

        return $this->tarOf($files);
    }

    /**
     * The resolver of readers.
     */
    private function readers(): ArchiveReaderResolver
    {
        return $this->app->make(ArchiveReaderResolver::class);
    }
}
