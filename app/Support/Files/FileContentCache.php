<?php

declare(strict_types=1);

namespace App\Support\Files;

use App\Support\Files\Dtos\FileStat;
use App\Support\Files\Dtos\KeptDigest;
use App\Support\Files\Dtos\KeptFile;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Container\Attributes\Config;
use PhpOption\Option;

/**
 * The bytes of settled files kept for repeated reads in one process, keyed by real path and dropped least recently
 * read first once they pass the byte limit. It counts every open it causes, per real path.
 */
final class FileContentCache
{
    /**
     * The kept files by real path, the least recently read first.
     *
     * @var array<string, KeptFile>
     */
    private array $kept = [];

    private int $keptBytes = 0;

    /**
     * @var array<string, int>
     */
    private array $opens = [];

    /**
     * The sha256 of each hashed file by real path.
     *
     * @var array<string, KeptDigest>
     */
    private array $digests = [];

    public function __construct(
        #[Config('journal.files.cached_bytes')]
        private readonly int $byteLimit,
        #[Config('journal.files.largest_cached_file')]
        private readonly int $fileByteLimit,
    ) {}

    /**
     * The file's bytes: the kept copy while its fingerprint holds, else the loader's, kept when the file allows.
     *
     * @param  Closure(): string  $loader
     */
    public function kept(FileStat $stat, Closure $loader): string
    {
        if ($this->holds($stat)) {
            return $this->touched($stat)->bytes;
        }

        $bytes = $this->fresh($stat, $loader);
        $this->keep(new KeptFile($stat, $bytes));

        return $bytes;
    }

    /**
     * The file's decoded JSON, kept with its bytes; a parser that throws keeps nothing new.
     *
     * @param  Closure(string): array<array-key, mixed>  $parser
     * @param  Closure(): string  $loader
     * @return array<array-key, mixed>
     */
    public function decoded(FileStat $stat, Closure $parser, Closure $loader): array
    {
        if (! $this->holds($stat)) {
            return $this->keptDecoded($stat, $this->fresh($stat, $loader), $parser);
        }

        $file = $this->touched($stat);

        if ($file->decoded === null) {
            return $this->keptDecoded($stat, $file->bytes, $parser);
        }

        return $file->decoded;
    }

    /**
     * The loader's bytes, never kept, with the open counted.
     *
     * @param  Closure(): string  $loader
     */
    public function fresh(FileStat $stat, Closure $loader): string
    {
        $this->opens[$stat->realPath] = $this->openCount($stat->realPath) + 1;

        return $loader();
    }

    /**
     * The file's sha256: the one hashed before while its fingerprint holds, else the hasher's, kept only for a file
     * that has settled, as kept bytes are.
     *
     * @param  Closure(): string  $hasher
     */
    public function digest(FileStat $stat, Closure $hasher): string
    {
        $path = $stat->realPath;

        $kept = $this->digests[$path] ?? null;

        if ($this->hasMatchingCacheEntry($kept, $stat)) {
            return $kept->digest;
        }

        $hashed = $this->fresh($stat, $hasher);

        if ($stat->isSettled(CarbonImmutable::now()->getTimestamp())) {
            $this->digests[$path] = new KeptDigest($stat, $hashed);
        }

        return $hashed;
    }

    /**
     * Forgets the kept bytes, decoded JSON and digest of a file, as a write to it must.
     */
    public function drop(string $realPath): void
    {
        unset($this->digests[$realPath]);
        $this->forget($realPath);
    }

    public function openCount(string $realPath): int
    {
        return Option::fromArraysValue($this->opens, $realPath)->getOrElse(0);
    }

    /**
     * How many bytes of file contents are kept now.
     */
    public function keptBytes(): int
    {
        return $this->keptBytes;
    }

    /**
     * Whether a copy is kept under this very fingerprint.
     */
    private function holds(FileStat $stat): bool
    {
        $path = $stat->realPath;

        return isset($this->kept[$path]) && $this->kept[$path]->stat->key() === $stat->key();
    }

    /**
     * The kept file, moved to the most recently read.
     */
    private function touched(FileStat $stat): KeptFile
    {
        $file = $this->kept[$stat->realPath];
        unset($this->kept[$stat->realPath]);
        $this->kept[$stat->realPath] = $file;

        return $file;
    }

    /**
     * @param  Closure(string): array<array-key, mixed>  $parser
     * @return array<array-key, mixed>
     */
    private function keptDecoded(FileStat $stat, string $bytes, Closure $parser): array
    {
        $decoded = $parser($bytes);
        $this->keep(new KeptFile($stat, $bytes, $decoded));

        return $decoded;
    }

    private function forget(string $realPath): void
    {
        if (! $this->hasCachedContents($realPath)) {
            return;
        }

        $this->keptBytes -= $this->kept[$realPath]->size();
        unset($this->kept[$realPath]);
    }

    private function keep(KeptFile $file): void
    {
        $this->forget($file->stat->realPath);

        $isSettled = $file->stat->isSettled(CarbonImmutable::now()->getTimestamp());

        if ($this->cannotCacheFile($file, $isSettled)) {
            return;
        }

        $this->kept[$file->stat->realPath] = $file;
        $this->keptBytes += $file->size();

        while ($this->keptBytes > $this->byteLimit) {
            $this->forget((string) array_key_first($this->kept));
        }
    }

    private function hasCachedContents(string $realPath): bool
    {
        return isset($this->kept[$realPath]);
    }

    /** @phpstan-assert-if-true !=null $kept */
    private function hasMatchingCacheEntry(
        \App\Support\Files\Dtos\KeptDigest|null $kept,
        \App\Support\Files\Dtos\FileStat $stat,
    ): bool
    {
        return $kept !== null && $kept->stat->key() === $stat->key();
    }

    private function cannotCacheFile(\App\Support\Files\Dtos\KeptFile $file, mixed $isSettled): bool
    {
        return $file->size() > $this->fileByteLimit || ! $isSettled;
    }
}
