<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the files the journal shares with the scripts outside its containers, which take one away or put a new one in its
 * place at any moment, also just while it is read.
 */
#[Scoped]
final readonly class SharedFileReader
{
    public function __construct(private Filesystem $files) {}

    /**
     * What the file holds; none when it is not there.
     *
     * @param  string  $path
     * @return Option<string>
     */
    public function textOf(string $path): Option
    {
        return $this->readWhileThere($path, $this->files->get(...));
    }

    /**
     * When the file was written last; none when it is not there.
     *
     * @param  string  $path
     * @return Option<CarbonImmutable>
     */
    public function writtenAt(string $path): Option
    {
        return $this->readWhileThere($path, $this->files->lastModified(...))
            ->map(CarbonImmutable::createFromTimestamp(...));
    }

    /**
     * What the reader gives of the file; none when it is not there, or no longer.
     *
     * @template TRead
     *
     * @param  string  $path
     * @param  callable(string): (TRead|false)  $read
     * @return Option<TRead>
     */
    private function readWhileThere(string $path, callable $read): Option
    {
        if (! $this->files->exists($path)) {
            return new None();
        }

        $found = rescue(static fn (): mixed => $read($path), false, report: false);

        if ($found === false) {
            return new None();
        }

        return new Some($found);
    }
}
