<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Options\Some;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\SnapshotFileReader;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(SnapshotFileReader::class)]
final class SnapshotFileReaderTest extends EngineTestCase
{
    public function test_a_file_is_read_once_and_then_comes_from_the_cache(): void
    {
        $containers = $this->createMock(ShortLivedContainerRunner::class);

        $containers->expects($this->once())
            ->method('resultOfBuild')
            ->willReturn(new ContainerResult(new Some(0), base64_encode("<?php\n")."\n"));

        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        $reader = $this->app->make(SnapshotFileReader::class);

        $this->assertSame("<?php\n", $reader->textOf($this->runIn('kept'), 'src/A.php')->get());
        $this->assertSame("<?php\n", $reader->textOf($this->runIn('kept'), 'src/A.php')->get());
    }

    public function test_a_file_that_is_gone_or_no_text_and_an_image_that_cannot_be_built_give_nothing(): void
    {
        $containers = $this->createStub(ShortLivedContainerRunner::class);

        $containers->method('resultOfBuild')->willReturnOnConsecutiveCalls(
            new ContainerResult(new Some(1), ''),
            new ContainerResult(new Some(0), base64_encode("GIF\0\xFF")),
            $this->throwException(ImageBuildFailed::of('journal-plugin-file', 'No Docker')),
        );

        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        $reader = $this->app->make(SnapshotFileReader::class);

        foreach (['gone.php', 'image.gif', 'later.php'] as $path) {
            $this->assertTrue($reader->textOf($this->runIn('kept'), $path)->isEmpty());
        }

        $this->assertTrue($reader->textOf($this->runIn(null), 'src/A.php')->isEmpty());
    }

    public function test_several_files_are_read_in_one_container_and_what_is_gone_or_no_text_is_left_out(): void
    {
        $printed = implode("\n", [base64_encode("<?php\n"), '', base64_encode("GIF\0\xFF"), '']);
        $containers = $this->createMock(ShortLivedContainerRunner::class);

        $containers->expects($this->once())
            ->method('resultOfBuild')
            ->willReturn(new ContainerResult(new Some(0), $printed));

        $this->app->instance(ShortLivedContainerRunner::class, $containers);

        $texts = $this->app->make(SnapshotFileReader::class)
            ->textsOf($this->runIn('kept'), ['src/A.php', 'gone.php', 'image.gif'], 100);

        $this->assertSame(['src/A.php' => "<?php\n"], $texts);
    }

    /**
     * A check that kept its files in the folder.
     */
    private function runIn(string|null $folder): PluginCheckRun
    {
        $run = new PluginCheckRun();

        $run->id = '01jrunaaaaaaaaaaaaaaaaaaaa';
        $run->snapshot_folder = $folder;

        return $run;
    }
}
