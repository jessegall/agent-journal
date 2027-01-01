<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Docker\Dto\SealPaths;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Docker\Exceptions\IncompleteDockerReply;
use App\Engine\Docker\ImageSealReader;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ImageSealReader::class)]
final class ImageSealReaderTest extends EngineTestCase
{
    private const string HOOK = '/usr/local/bin/journal-hook';

    public function test_the_seal_changes_with_the_bytes_and_the_rights_of_a_protected_file_but_not_its_time(): void
    {
        $docker = new SeenDocker();
        $reader = $this->readerOn($docker);

        $docker->archives = [self::HOOK => self::tar('relay', '0000755', '1')];
        $seal = $reader->sealOf('image-1', self::paths())->digest;

        $docker->archives = [self::HOOK => self::tar('relay', '0000755', '2')];
        $this->assertSame($seal, $reader->sealOf('image-2', self::paths())->digest);

        $changes = [
            'image-3' => self::tar('other', '0000755', '1'),
            'image-4' => self::tar('relay', '0000777', '1'),
        ];

        foreach ($changes as $image => $changed) {
            $docker->archives = [self::HOOK => $changed];
            $this->assertNotSame($seal, $reader->sealOf($image, self::paths())->digest);
        }

        $docker->archives = [];
        $this->assertNotSame($seal, $reader->sealOf('image-5', self::paths())->digest);
    }

    public function test_the_seal_changes_with_every_byte_of_a_long_link_name(): void
    {
        $docker = new SeenDocker();
        $reader = $this->readerOn($docker);

        $docker->archives = [self::HOOK => self::tarWithLink('dash')];
        $seal = $reader->sealOf('image-1', self::paths())->digest;

        $docker->archives = [self::HOOK => self::tarWithLink("dash\nother")];
        $this->assertNotSame($seal, $reader->sealOf('image-2', self::paths())->digest);
    }

    public function test_an_image_is_read_once_and_a_reading_that_failed_is_not_remembered(): void
    {
        $docker = new SeenDocker();
        $reader = $this->readerOn($docker);
        $docker->archives = [self::HOOK => substr(self::tar('relay', '0000755', '1'), 0, 514)];

        $this->assertThrows(fn () => $reader->sealOf('image', self::paths()), IncompleteDockerReply::class);

        $docker->archives = [self::HOOK => self::tar('relay', '0000755', '1')];
        $seal = $reader->sealOf('image', self::paths())->digest;

        $docker->archives = [];
        $this->assertSame($seal, $reader->sealOf('image', self::paths())->digest);
    }

    public function test_the_seal_changes_with_the_owner_of_a_folder(): void
    {
        $docker = new SeenDocker();
        $reader = $this->readerOn($docker);
        $paths = new SealPaths([], [], ['/usr/local/bin']);

        $docker->archives = ['/usr/local/bin' => self::tar('', '0000755', '1')];
        $seal = $reader->sealOf('image-1', $paths)->digest;

        $docker->archives = ['/usr/local/bin' => substr_replace(self::tar('', '0000755', '1'), "0001750\0", 108, 8)];
        $this->assertNotSame($seal, $reader->sealOf('image-2', $paths)->digest);
    }

    #[DataProvider('steeringVariables')]
    public function test_the_seal_changes_with_a_variable_that_steers_where_a_program_connects(string $variable): void
    {
        $docker = new SeenDocker();
        $reader = $this->readerOn($docker);
        $docker->heldImages = ['plain' => 'plain', 'steered' => 'steered'];
        $docker->imageVariables = ['steered' => [$variable]];

        $this->assertNotSame(
            $reader->sealOf('plain', self::paths())->digest,
            $reader->sealOf('steered', self::paths())->digest,
        );
    }

    /**
     * Variables an image may not set differently.
     *
     * @return array<string, array{string}>
     */
    public static function steeringVariables(): array
    {
        return [
            'a proxy' => ['http_proxy=http://127.0.0.1:3128'],
            'a proxy in capitals' => ['ALL_PROXY=http://127.0.0.1:3128'],
            'an exception to a proxy' => ['no_proxy=journal'],
            'a provider address' => ['ANTHROPIC_BASE_URL=http://127.0.0.1'],
            'another provider address' => ['OPENAI_BASE_URL=http://127.0.0.1'],
        ];
    }

    public function test_the_seal_changes_with_what_an_image_does_by_itself_and_with_the_labels_of_the_journal(): void
    {
        $docker = new SeenDocker();
        $reader = $this->readerOn($docker);
        $docker->heldImages = ['plain' => 'plain', 'checked' => 'checked', 'later' => 'later', 'named' => 'named'];
        $docker->imageSettings = [
            'checked' => ['Healthcheck' => ['Test' => ['CMD', 'true']]],
            'later' => ['OnBuild' => ['RUN true']],
        ];
        $docker->imageLabels = ['named' => ['journal.contract' => 'other']];
        $plain = $reader->sealOf('plain', self::paths())->digest;

        foreach (['checked', 'later', 'named'] as $image) {
            $this->assertNotSame($plain, $reader->sealOf($image, self::paths())->digest, $image);
        }
    }

    public function test_an_image_built_before_images_were_marked_has_the_seal_of_one_that_is_marked(): void
    {
        $docker = new SeenDocker();
        $reader = $this->readerOn($docker);
        $docker->heldImages = ['plain' => 'plain', 'marked' => 'marked'];
        $docker->imageLabels = ['marked' => VolumeLabel::markOf('01mb83qdz4k5sbv7e2n8x0h9wt')];

        $this->assertSame(
            $reader->sealOf('plain', self::paths())->digest,
            $reader->sealOf('marked', self::paths())->digest,
        );
    }

    public function test_an_image_keeps_the_path_only_when_folders_come_after_it(): void
    {
        $docker = new SeenDocker();
        $reader = $this->readerOn($docker);

        $docker->heldImages = ['provider' => 'provider', 'behind' => 'behind', 'before' => 'before'];
        $docker->imageVariables = [
            'provider' => ['PATH=/usr/bin:/bin'],
            'behind' => ['PATH=/usr/bin:/bin:/opt/exports'],
            'before' => ['PATH=/opt/x:/usr/bin:/bin'],
        ];

        $this->assertTrue($reader->keepsPath('provider', 'behind'));
        $this->assertTrue($reader->keepsPath('provider', 'provider'));
        $this->assertFalse($reader->keepsPath('provider', 'before'));
    }

    /**
     * The one path the tests seal.
     */
    private static function paths(): SealPaths
    {
        return new SealPaths([self::HOOK], [], []);
    }

    /**
     * A reader on the Docker stand-in.
     */
    private function readerOn(SeenDocker $docker): ImageSealReader
    {
        return new ImageSealReader($docker, new Repository(new ArrayStore()));
    }

    /**
     * An archive of one file whose link name stands in a record before it, as Docker gives a long one.
     */
    private static function tarWithLink(string $link): string
    {
        $field = " linkpath={$link}\n";
        $length = strlen($field) + strlen((string) strlen($field));
        $length = strlen($field) + strlen((string) $length);
        $record = "{$length}{$field}";

        $header = str_pad('records', 100, "\0")
            ."0000644\0"
            ."0000000\0"
            ."0000000\0"
            .sprintf('%011o', strlen($record))."\0"
            .sprintf('%011o', 0)."\0"
            .'        '
            .'x';

        return str_pad($header, 512, "\0").str_pad($record, 512, "\0").self::tar('', '0000777', '1');
    }

    /**
     * An archive of one file, as Docker gives it.
     */
    private static function tar(string $bytes, string $mode, string $time): string
    {
        $header = str_pad('journal-hook', 100, "\0")
            .$mode."\0"
            ."0000000\0"
            ."0000000\0"
            .sprintf('%011o', strlen($bytes))."\0"
            .sprintf('%011o', (int) $time)."\0"
            .'        '
            .'0';

        return str_pad($header, 512, "\0").str_pad($bytes, 512, "\0").str_repeat("\0", 1024);
    }
}
