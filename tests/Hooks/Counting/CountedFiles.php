<?php

declare(strict_types=1);

namespace Tests\Hooks\Counting;

use App\Engine\Files\JournalFilesystem;
use App\Engine\Options\Option;
use Illuminate\Support\LazyCollection;
use Override;

/**
 * The files of the journal, which counts those it reads, writes and looks for by their folder.
 */
final class CountedFiles extends JournalFilesystem
{
    public function __construct(private readonly FileCounter $counter) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function exists($path): bool
    {
        $this->counter->countLook((string) $path);

        return parent::exists($path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFile($file): bool
    {
        $this->counter->countLook((string) $file);

        return parent::isFile($file);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function get($path, $lock = false): string
    {
        $text = parent::get($path, $lock);

        $this->counter->countRead((string) $path, strlen($text));

        return $text;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startOf(string $path, int $bytes, int $offset = 0): string
    {
        $start = parent::startOf($path, $bytes, $offset);

        $this->counter->countRead($path, strlen($start));

        return $start;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function textEndIn(string $folder, string $name, int $bytesLimit): Option
    {
        $end = parent::textEndIn($folder, $name, $bytesLimit);

        foreach ($end as $text) {
            $this->counter->countRead("{$folder}/{$name}", strlen($text));
        }

        return $end;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lines($path): LazyCollection
    {
        $lines = parent::lines($path);

        $this->counter->countRead((string) $path, (int) parent::size($path));

        return $lines;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hash($path, $algorithm = 'md5'): string|false
    {
        $this->counter->countRead((string) $path, (int) parent::size($path));

        return parent::hash($path, $algorithm);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function put($path, $contents, $lock = false): int|bool
    {
        $written = parent::put($path, $contents, $lock);

        $this->counter->countWritten((string) $path, (int) $written);

        return $written;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function replace($path, $content, $mode = null): void
    {
        parent::replace($path, $content, $mode);

        $this->counter->countWritten((string) $path, strlen((string) $content));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function writeStream(string $path, mixed $source, int $bytesLimit): Option
    {
        $written = parent::writeStream($path, $source, $bytesLimit);

        foreach ($written as $bytes) {
            $this->counter->countWritten($path, $bytes);
        }

        return $written;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function append($path, $data, $lock = false): int
    {
        $written = (int) parent::append($path, $data, $lock);

        $this->counter->countWritten((string) $path, $written);

        return $written;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function copy($path, $target): bool
    {
        $isCopied = parent::copy($path, $target);

        $this->counter->countWritten((string) $target, (int) parent::size($target));

        return $isCopied;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete($paths): bool
    {
        foreach (is_array($paths) ? $paths : func_get_args() as $path) {
            $this->counter->countRemoved((string) $path);
        }

        return parent::delete($paths);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function files($directory, $hidden = false, array|string|int $depth = 0): array
    {
        $this->counter->countList((string) $directory);

        return parent::files($directory, $hidden, $depth);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function allFiles($directory, $hidden = false): array
    {
        $this->counter->countList((string) $directory);

        return parent::allFiles($directory, $hidden);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function directories($directory, array|string|int $depth = 0): array
    {
        $this->counter->countList((string) $directory);

        return parent::directories($directory, $depth);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function glob($pattern, $flags = 0): array|false
    {
        $this->counter->countList(dirname((string) $pattern));

        return parent::glob($pattern, $flags);
    }
}
