<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\FilesystemAdapter;
use Override;

/**
 * One disk, which counts the files it reads, writes and looks for.
 */
final readonly class CountedDisk implements FilesystemAdapter
{
    /**
     * @param  FilesystemAdapter  $disk
     * @param  FileCounter  $counter
     * @param  string  $root  the folder of the disk
     */
    public function __construct(private FilesystemAdapter $disk, private FileCounter $counter, private string $root) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileExists(string $path): bool
    {
        $this->counter->countLook("{$this->root}/{$path}");

        return $this->disk->fileExists($path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function directoryExists(string $path): bool
    {
        $this->counter->countLook("{$this->root}/{$path}");

        return $this->disk->directoryExists($path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function write(string $path, string $contents, Config $config): void
    {
        $this->disk->write($path, $contents, $config);

        $this->counter->countWritten("{$this->root}/{$path}", strlen($contents));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeStream(string $path, $contents, Config $config): void
    {
        $this->disk->writeStream($path, $contents, $config);

        $this->counter->countWritten("{$this->root}/{$path}", $this->bytesOf($path));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(string $path): string
    {
        $text = $this->disk->read($path);

        $this->counter->countRead("{$this->root}/{$path}", strlen($text));

        return $text;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readStream(string $path)
    {
        $this->counter->countRead("{$this->root}/{$path}", $this->bytesOf($path));

        return $this->disk->readStream($path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(string $path): void
    {
        $this->counter->countRemoved("{$this->root}/{$path}");

        $this->disk->delete($path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function deleteDirectory(string $path): void
    {
        $this->counter->countRemoved("{$this->root}/{$path}");

        $this->disk->deleteDirectory($path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createDirectory(string $path, Config $config): void
    {
        $this->disk->createDirectory($path, $config);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function setVisibility(string $path, string $visibility): void
    {
        $this->disk->setVisibility($path, $visibility);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function visibility(string $path): FileAttributes
    {
        return $this->disk->visibility($path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mimeType(string $path): FileAttributes
    {
        return $this->disk->mimeType($path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lastModified(string $path): FileAttributes
    {
        return $this->disk->lastModified($path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileSize(string $path): FileAttributes
    {
        return $this->disk->fileSize($path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listContents(string $path, bool $deep): iterable
    {
        $this->counter->countList("{$this->root}/{$path}");

        return $this->disk->listContents($path, $deep);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function move(string $source, string $destination, Config $config): void
    {
        $this->disk->move($source, $destination, $config);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function copy(string $source, string $destination, Config $config): void
    {
        $this->disk->copy($source, $destination, $config);

        $this->counter->countWritten("{$this->root}/{$destination}", $this->bytesOf($destination));
    }

    private function bytesOf(string $path): int
    {
        return (int) $this->disk->fileSize($path)->fileSize();
    }
}
