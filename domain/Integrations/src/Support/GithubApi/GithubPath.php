<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A path of GitHub's API, taken apart once: what is judged and what is sent come from the same names.
 */
final class GithubPath extends JournalDto
{
    /**
     * A name that leads somewhere else in an address, or stands for nothing.
     */
    private const array STEPS = ['', '.', '..'];

    /**
     * @param  list<string>  $names  what stood between the slashes, without the marks an address needs
     */
    private function __construct(public readonly array $names) {}

    /**
     * The path as it was written in an address; none for one a server can read as another.
     *
     * @param  string  $written
     * @return Option<self>
     */
    public static function read(string $written): Option
    {
        if ($written === '') {
            return new Some(new self([]));
        }

        $path = new self(array_map(rawurldecode(...), explode('/', $written)));
        $whole = $path->decoded();
        $isPlain = preg_match('/[\x00-\x1f\x7f\\\\]/', $whole) === 0;

        if (! $isPlain || array_intersect(explode('/', $whole), self::STEPS) !== []) {
            return new None();
        }

        return new Some($path);
    }

    /**
     * The path as it goes in an address, each name with the marks it needs.
     */
    public function written(): string
    {
        return implode('/', array_map(rawurlencode(...), $this->names));
    }

    /**
     * The path as a server reads it that takes a written slash in a name for one between two names.
     */
    public function decoded(): string
    {
        return implode('/', $this->names);
    }

    /**
     * What follows the first names.
     */
    public function after(int $count): self
    {
        return new self(array_slice($this->names, $count));
    }
}
