<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * A path of GitHub's API, taken apart once: what is judged and what is sent come from the same names.
 */
final class GithubPath extends JournalDto implements InstanceComparator
{
    use ComparesInstances;

    /**
     * What makes that servers read a path in more than one way: a mark no name has, and a name that leads somewhere else in
     * an address or stands for nothing.
     */
    private const string UNCERTAIN = '#[\x00-\x1f\x7f\\\\]|(?:^|/)\.{0,2}(?:/|$)#D';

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
        if (strlen($written) === 0) {
            return new Some(new self([]));
        }

        $path = new self(array_map(rawurldecode(...), explode('/', $written)));

        if (preg_match(self::UNCERTAIN, $path->decoded()) === 1) {
            return new None();
        }

        return new Some($path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function equals(InstanceComparator $other): bool
    {
        return $other instanceof self && $this->names === $other->names;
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
