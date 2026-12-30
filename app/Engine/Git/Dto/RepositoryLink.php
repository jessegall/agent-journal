<?php

declare(strict_types=1);

namespace App\Engine\Git\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Git\Enums\RevisionType;
use App\Engine\Git\Exceptions\RepositoryLinkRefused;
use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use Illuminate\Support\Str;

/**
 * A link a user gives to a repository: its address, and the branch, tag or commit the link points at when it names one.
 */
final class RepositoryLink extends JournalDto
{
    /**
     * A link into a repository: the repository, then the page of a branch, a tag or a commit.
     */
    private const string REVISION_PATTERN = '#^(?<repository>.+?)(?:/-)?/'
        .'(?:tree/(?<branch>.+?)|releases/tag/(?<tag>.+?)|commit/(?<commit>[0-9a-f]{40}))/?$#Di';

    /**
     * A name Git reads as one branch, tag or commit and as nothing else.
     */
    private const string NAME_PATTERN = '#^(?![-/.])(?!.*\.\.)[a-z0-9._/-]+$#Di';

    /**
     * The login of Git over SSH, which holds no key.
     */
    private const string SSH_LOGIN_PATTERN = '#^(?:ssh://)?git@#i';

    /**
     * @param  RepositoryAddress  $address
     * @param  Option<RepositoryRevision>  $revision  none for a link to the repository itself
     */
    public function __construct(
        public readonly RepositoryAddress $address,
        public readonly Option $revision = new None(),
    ) {}

    /**
     * The link in the text; none for a text that is no link to one repository, and refused for one that holds a login.
     *
     * @param  string  $text
     * @return Option<self>
     *
     * @throws RepositoryLinkRefused
     */
    public static function read(string $text): Option
    {
        $link = trim($text);

        if (self::holdsLogin($link)) {
            throw RepositoryLinkRefused::keyInLink();
        }

        if (preg_match(self::REVISION_PATTERN, $link, $matches, PREG_UNMATCHED_AS_NULL) !== 1) {
            return RepositoryAddress::typed($link)->map(
                static fn (RepositoryAddress $address): self => new self($address),
            );
        }

        return self::at($matches['repository'], self::revisionIn($matches));
    }

    /**
     * The link to the revision of the repository; none when either is not one.
     *
     * @param  string  $repository
     * @param  RepositoryRevision  $revision
     * @return Option<self>
     */
    private static function at(string $repository, RepositoryRevision $revision): Option
    {
        if (preg_match(self::NAME_PATTERN, $revision->name) !== 1) {
            return new None();
        }

        return RepositoryAddress::typed($repository)
            ->map(static fn (RepositoryAddress $address): self => new self($address, new Some($revision)));
    }

    /**
     * The revision the link names.
     *
     * @param  array<array-key, ?string>  $matches
     * @return RepositoryRevision
     */
    private static function revisionIn(array $matches): RepositoryRevision
    {
        return match (true) {
            isset($matches['branch']) => new RepositoryRevision(RevisionType::Branch, $matches['branch']),
            isset($matches['tag']) => new RepositoryRevision(RevisionType::Tag, $matches['tag']),
            default => new RepositoryRevision(RevisionType::Commit, mb_strtolower((string) $matches['commit'])),
        };
    }

    /**
     * Whether the server of the link stands behind a login, such as a name, a password or a key.
     */
    private static function holdsLogin(string $link): bool
    {
        $rest = MatchRemover::remove(self::SSH_LOGIN_PATTERN, $link);

        return str_contains(Str::before(Str::after($rest, '://'), '/'), '@');
    }
}
