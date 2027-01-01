<?php

declare(strict_types=1);

namespace Domain\Artifacts\Tests\Support;

use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Support\ArtifactDisk;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ArtifactDisk::class)]
final class ArtifactDiskTest extends EngineTestCase
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('artifacts');
    }

    public function test_a_file_that_grows_over_its_limit_is_stopped_at_the_edge(): void
    {
        $source = $this->sourceOf(str_repeat('a', 200_000));

        try {
            $this->app->make(ArtifactDisk::class)->hold($source, 100_000, 'data/big.txt');

            $this->fail('The file was not stopped.');
        } catch (ArtifactRefused $refused) {
            $this->assertSame(
                ArtifactRefused::fileTooLarge('data/big.txt', 100_000, 65_536)->getMessage(),
                $refused->getMessage(),
            );
        }

        $this->assertSame([], Storage::disk('artifacts')->allFiles());
    }

    public function test_a_file_that_is_named_again_while_it_leaves_stays(): void
    {
        $disk = $this->app->make(ArtifactDisk::class);
        $held = $disk->hold($this->sourceOf('h1 {}'), 100, 'style.css');

        $disk->keep($held);

        $this->assertTrue($disk->setAside($held->digest));

        $disk->putBack($held->digest);

        $this->assertSame('h1 {}', $disk->read($held->digest));
        $this->assertTrue($disk->setAside($held->digest));

        $disk->removeSetAside($held->digest);

        $this->assertSame([], Storage::disk('artifacts')->allFiles());
    }

    /**
     * The content opened to be read from its start.
     *
     * @param  string  $content
     * @return resource
     */
    private function sourceOf(string $content)
    {
        $source = fopen('php://temp', 'w+b');

        fwrite($source, $content);

        rewind($source);

        return $source;
    }
}
