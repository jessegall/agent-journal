<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Options\Option;
use Closure;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the parts of one go of work read or worked out, so each of them uses what another one had already: the parts of a
 * page, or the listeners that draw a hook call. A write lets go of all of it, and apart from such a go nothing is kept.
 */
#[Scoped]
final class PageMemory
{
    /**
     * Whether what is read is kept now.
     */
    private bool $isKept = false;

    /**
     * Each value, by the name it was kept under.
     *
     * @var array<string, mixed>
     */
    private array $values = [];

    /**
     * What belongs to each id, none for one that was not found, by the name of what was read and the id.
     *
     * @var array<string, Option<mixed>>
     */
    private array $found = [];

    /**
     * How often the database had changed when they were read.
     */
    private int $changes = 0;

    public function __construct(private readonly QueryMemory $queries) {}

    /**
     * Keeps what is read while the work runs. Work inside other such work leaves what is kept for it to read anew.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function during(Closure $work): mixed
    {
        $wasKept = $this->isKept;

        $this->isKept = true;

        try {
            return $work();
        } finally {
            $this->isKept = $wasKept;
            $this->values = [];
            $this->found = [];
        }
    }

    /**
     * Runs the work with what the work around it keeps, or keeps what it reads while it runs when none does.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function shared(Closure $work): mixed
    {
        if ($this->isKept) {
            return $work();
        }

        return $this->during($work);
    }

    /**
     * The value under the name, read when no part of the page read it before.
     *
     * @template TValue
     *
     * @param  string  $name
     * @param  Closure(): TValue  $read
     * @return TValue
     */
    public function remember(string $name, Closure $read): mixed
    {
        if (! $this->isKept) {
            return $read();
        }

        $this->forgetWhenChanged();

        if (! array_key_exists($name, $this->values)) {
            $value = $read();

            $this->values[$name] = $value;

            return $value;
        }

        return $this->values[$name];
    }

    /**
     * What belongs to each id, by the id; those no part of the page read before are read together. One that is not found
     * is left out.
     *
     * @template TValue
     *
     * @param  string  $name
     * @param  list<string>  $ids
     * @param  Closure(list<string>): array<string, TValue>  $read
     * @return array<string, TValue>
     */
    public function rememberEach(string $name, array $ids, Closure $read): array
    {
        if ($ids === []) {
            return [];
        }

        if (! $this->isKept) {
            return $read($ids);
        }

        $this->forgetWhenChanged();

        $known = [];
        $unreadIds = [];

        foreach (array_unique($ids) as $id) {
            if (! array_key_exists("{$name} {$id}", $this->found)) {
                $unreadIds[] = $id;

                continue;
            }

            foreach ($this->found["{$name} {$id}"] as $value) {
                $known[$id] = $value;
            }
        }

        if ($unreadIds === []) {
            return $known;
        }

        $values = $read($unreadIds);

        foreach ($unreadIds as $id) {
            $this->found["{$name} {$id}"] = Option::fromArraysValue($values, $id);
        }

        return array_replace($known, $values);
    }

    /**
     * Lets go of everything once something in the database changed since it was read.
     */
    private function forgetWhenChanged(): void
    {
        $changes = $this->queries->changes();

        if ($this->changes === $changes) {
            return;
        }

        $this->changes = $changes;
        $this->values = [];
        $this->found = [];
    }
}
