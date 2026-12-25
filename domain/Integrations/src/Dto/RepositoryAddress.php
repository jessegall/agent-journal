<?php

declare(strict_types=1);

namespace Domain\Integrations\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Override;

/**
 * Where a repository stands: the server, its owner there and its name, in small letters, as capitals make no difference at GitHub.
 */
final class RepositoryAddress extends JournalDto implements InstanceComparator
{
    use ComparesInstances;

    /**
     * An address of the web or of SSH: the server, the owner and the name, with nothing after it.
     */
    private const string PATTERN = '#^(?:https://(?:[^@/]+@)?|ssh://(?:[^@/]+@)?|[^@/:]+@)([a-z0-9.-]+)(?::\d+)?[/:]'
        .'([a-z0-9_.-]+)/([a-z0-9_.-]+?)(?:\.git)?/?$#D';

    /**
     * A name that leads somewhere else in an address.
     */
    private const array STEPS = ['.', '..'];

    private function __construct(
        public readonly string $host,
        public readonly string $owner,
        public readonly string $name,
    ) {}

    /**
     * The address in the text; none for a text that is no address of one repository.
     *
     * @param  string  $text
     * @return Option<self>
     */
    public static function read(string $text): Option
    {
        if (preg_match(self::PATTERN, mb_strtolower(trim($text)), $matches) !== 1) {
            return new None();
        }

        [, $host, $owner, $name] = $matches;

        if (array_intersect([$owner, $name], self::STEPS) !== []) {
            return new None();
        }

        return new Some(new self($host, $owner, $name));
    }

    /**
     * An address that stands for any repository of the owner, by a name no repository has.
     */
    public static function anyOf(string $host, string $owner): self
    {
        return new self($host, $owner, '*');
    }

    /**
     * The address of a repository written owner/name on the server; none for another text.
     *
     * @param  string  $host
     * @param  string  $repository
     * @return Option<self>
     */
    public static function on(string $host, string $repository): Option
    {
        return self::read("https://{$host}/{$repository}");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function equals(InstanceComparator $other): bool
    {
        return $other instanceof self
            && $this->host === $other->host
            && $this->owner === $other->owner
            && $this->name === $other->name;
    }

    /**
     * The repository as a user reads it.
     */
    public function fullName(): string
    {
        return "{$this->owner}/{$this->name}";
    }
}
