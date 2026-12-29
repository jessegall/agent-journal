<?php

declare(strict_types=1);

namespace Tests\Engine\Files;

use App\Engine\Files\FolderMaker;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToCreateDirectory;
use Mockery;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FolderMaker::class)]
final class FolderMakerTest extends EngineTestCase
{
    public function test_it_makes_a_folder_that_is_not_there(): void
    {
        $disk = Storage::fake('uploads');

        new FolderMaker()->make($disk, 'shared');

        $this->assertTrue($disk->directoryExists('shared'));
    }

    #[TestWith(['shared', '.'])]
    #[TestWith(['inboxes/one', 'inboxes'])]
    public function test_a_folder_another_made_in_the_meantime_is_as_good(string $folder, string $parent): void
    {
        $disk = $this->diskThatRefuses($folder);
        $disk->expects('directories')->with($parent)->andReturn([$folder]);

        new FolderMaker()->make($disk, $folder);
    }

    public function test_a_folder_that_really_cannot_be_made_is_refused(): void
    {
        $disk = $this->diskThatRefuses('shared');
        $disk->expects('directories')->with('.')->andReturn([]);

        $this->assertThrows(fn () => new FolderMaker()->make($disk, 'shared'), UnableToCreateDirectory::class);
    }

    /**
     * A disk on which making the folder fails, as it does when another makes it at that moment.
     */
    private function diskThatRefuses(string $folder): Filesystem&Mockery\MockInterface
    {
        $disk = Mockery::mock(Filesystem::class);
        $disk->expects('makeDirectory')->with($folder)->andThrow(UnableToCreateDirectory::atLocation($folder, 'File exists'));

        return $disk;
    }
}
