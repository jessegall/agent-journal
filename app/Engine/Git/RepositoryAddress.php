<?php

declare(strict_types=1);

namespace App\Engine\Git;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\Concerns\ComparesInstances;
use App\Engine\Domains\Contracts\InstanceComparator;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use Illuminate\Support\Str;
use Override;

/**
 * Where a repository is: its server with the port when that is not the usual one, the path of its owner, and its name.
 * GitHub reads capitals and small letters as the same, so there it is kept in small letters; elsewhere as it is written.
 */
final class RepositoryAddress extends JournalDto implements InstanceComparator
{
    use ComparesInstances;

    /**
     * The server of GitHub.
     */
    public const string GITHUB_HOST = 'github.com';

    /**
     * An address of the web: the server, its port and the path.
     */
    private const string WEB_PATTERN = '#^https://(?:[^@/]+@)?([a-z0-9][a-z0-9.-]*)(?::(\d{1,5}))?/(.+)$#Di';

    /**
     * An address of SSH: the server and the path. With its scheme it may have a port, which is that of SSH and not of the
     * web; in the short form all that follows the colon is the path.
     */
    private const string SSH_PATTERN = '#^(?|ssh://(?:[^@/]+@)?([a-z0-9][a-z0-9.-]*)(?::\d+)?[/:](.+)'
        .'|[^@/:]+@([a-z0-9][a-z0-9.-]*):(.+))$#Di';

    /**
     * A server alone: its name with a dot, and its port.
     */
    private const string SERVER_PATTERN = '#^(?:https://)?([a-z0-9][a-z0-9-]*(?:\.[a-z0-9-]+)+)(?::(\d{1,5}))?/?$#Di';

    /**
     * One step of a path. A step with a percent sign is refused, as a server may read another path in it.
     */
    private const string STEP_PATTERN = '#^[a-z0-9_.~-]+$#Di';

    /**
     * The steps of a path with an owner and a name, which is all GitHub has.
     */
    private const int FEWEST_STEPS = 2;

    /**
     * The steps that lead somewhere else in an address, or into the inside of a repository.
     */
    private const array MOVING_STEPS = ['.', '..', '.git'];

    /**
     * The port of the web that needs no mention.
     */
    private const int USUAL_PORT = 443;

    /**
     * The most characters of a path, as the tables hold.
     */
    private const int LENGTH_LIMIT = 200;

    private function __construct(
        public readonly string $host,
        public readonly string $owner,
        public readonly string $name,
    ) {}

    /**
     * The owner of the repository at the address with its host, such as github.com/wren; the text itself when it is no
     * address of a repository.
     */
    public static function ownerNameOf(string $address): string
    {
        return self::read($address)
            ->map(static fn (self $found): string => "{$found->host}/{$found->owner}")
            ->getOrElse($address);
    }

    /**
     * The address in the text; none for a text that is no address of one repository.
     *
     * @param  string  $text
     * @return Option<self>
     */
    public static function read(string $text): Option
    {
        $address = trim($text);

        if (preg_match(self::WEB_PATTERN, $address, $matches) === 1) {
            [, $host, $port, $path] = $matches;

            return self::at(self::serverOf($host, $port), $path);
        }

        if (preg_match(self::SSH_PATTERN, $address, $matches) === 1) {
            [, $host, $path] = $matches;

            return self::at(mb_strtolower($host), $path);
        }

        return new None();
    }

    /**
     * The server a text names by its address on the web, or by its name with or without a port; none for another text.
     *
     * @param  string  $text
     * @return Option<string>
     */
    public static function serverIn(string $text): Option
    {
        if (preg_match(self::SERVER_PATTERN, trim($text), $matches, PREG_UNMATCHED_AS_NULL) !== 1) {
            return new None();
        }

        return new Some(self::serverOf((string) $matches[1], (string) $matches[2]));
    }

    /**
     * Whether the server is that of GitHub.
     */
    public static function isServerOfGithub(string $server): bool
    {
        return in_array($server, [self::GITHUB_HOST, 'www.'.self::GITHUB_HOST], true);
    }

    /**
     * The address as a user types it: a whole one, one without https, or owner/name for GitHub; none for another text.
     *
     * @param  string  $text
     * @return Option<self>
     */
    public static function typed(string $text): Option
    {
        $address = trim($text);

        return self::read($address)->orElse(self::withoutScheme($address));
    }

    /**
     * An address that stands for any repository of the owner, by a name no repository has.
     */
    public static function anyOf(string $host, string $owner): self
    {
        return new self($host, self::writtenOn($host, $owner), '*');
    }

    /**
     * The address of a repository on the server by its path, such as owner/name; none for another text.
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
     * Whether it differs from the other address in capitals at most. For the decision of a user about a repository,
     * never for what a key is opened for.
     */
    public function isLike(self $other): bool
    {
        return mb_strtolower($this->displayName()) === mb_strtolower($other->displayName());
    }

    /**
     * Whether the repository is at GitHub.
     */
    public function isAtGithub(): bool
    {
        return $this->host === self::GITHUB_HOST;
    }

    /**
     * The path of the repository on its server.
     */
    public function fullName(): string
    {
        return "{$this->owner}/{$this->name}";
    }

    /**
     * The owner as a user reads it: alone at GitHub, and with its server elsewhere.
     */
    public function ownerName(): string
    {
        if ($this->isAtGithub()) {
            return $this->owner;
        }

        return "{$this->host}/{$this->owner}";
    }

    /**
     * The repository as a user reads it: its path at GitHub, and with its server elsewhere.
     */
    public function displayName(): string
    {
        return "{$this->ownerName()}/{$this->name}";
    }

    /**
     * The address of the repository on the web.
     */
    public function webAddress(): string
    {
        return "https://{$this->host}/{$this->fullName()}";
    }

    /**
     * The address in a text without https: one that begins with a server, or else the path of one at GitHub.
     *
     * @param  string  $text
     * @return Option<self>
     */
    private static function withoutScheme(string $text): Option
    {
        if (str_contains(Str::before($text, '/'), '.')) {
            return self::read("https://{$text}");
        }

        return self::on(self::GITHUB_HOST, $text);
    }

    /**
     * The repository at the path of the server; none for a path that names no single one.
     *
     * @param  string  $host
     * @param  string  $path
     * @return Option<self>
     */
    private static function at(string $host, string $path): Option
    {
        $steps = explode('/', Str::chopEnd(self::writtenOn($host, $path), '/'));
        $name = MatchRemover::remove('#(?<=.)(?:\.git)+$#D', (string) array_pop($steps));
        $address = new self($host, implode('/', $steps), $name);

        return Option::when($address->isWhole([...$steps, $name]), $address);
    }

    /**
     * The server as its address names it, with the port when that is not the usual one of the web.
     */
    private static function serverOf(string $host, int|string $port): string
    {
        $server = mb_strtolower($host);
        $number = (int) $port;
        $isUsual = in_array($number, [0, self::USUAL_PORT], true);

        if ($isUsual) {
            return $server;
        }

        return "{$server}:{$number}";
    }

    /**
     * The path as the server keeps it: in small letters at GitHub, and as it is written elsewhere.
     */
    private static function writtenOn(string $host, string $path): string
    {
        if ($host === self::GITHUB_HOST) {
            return mb_strtolower($path);
        }

        return $path;
    }

    /**
     * Whether the steps lead to one repository: an owner and a name at GitHub, and at least those elsewhere.
     *
     * @param  list<string>  $steps
     * @return bool
     */
    private function isWhole(array $steps): bool
    {
        $count = count($steps);

        return $count >= self::FEWEST_STEPS
            && ($count === self::FEWEST_STEPS || ! $this->isAtGithub())
            && mb_strlen($this->fullName()) <= self::LENGTH_LIMIT
            && array_all($steps, self::isStep(...));
    }

    /**
     * Whether the text is one step of a path that leads nowhere else.
     */
    private static function isStep(string $text): bool
    {
        return preg_match(self::STEP_PATTERN, $text) === 1 && ! in_array($text, self::MOVING_STEPS, true);
    }
}
