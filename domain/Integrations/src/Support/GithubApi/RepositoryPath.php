<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\RepositoryAddress;

/**
 * The repository a path of GitHub's API is about, and what follows its name there.
 */
final class RepositoryPath extends JournalDto
{
    /**
     * What a login may read that is about no repository: whose it is, and what the API is.
     */
    private const array FREE_PATHS = ['', 'user', 'meta', 'versions', 'rate_limit'];

    /**
     * What may be read of one repository. What gives texts of other repositories is left out, such as the timeline of an
     * issue, its events and its parent.
     */
    private const array READABLE_PATHS = [
        'actions/(artifacts|caches|jobs|runs|workflows)(/.+)?',
        'actions/cache/usage',
        '(assignees|branches|check-runs|check-suites|collaborators|contents|deployments|environments)(/.+)?',
        'commits(/[^:]+)?',
        'comments(/\d+(/reactions)?)?',
        'compare/[^:]+',
        '(contributors|languages|license|readme|tags|topics|stats/.+)',
        'git/.+',
        'issues',
        'issues/comments(/\d+(/reactions)?)?',
        'issues/\d+(/(comments|labels|reactions))?',
        'labels(/[^/]+)?',
        'milestones(/\d+(/labels)?)?',
        'pulls',
        'pulls/comments(/\d+(/reactions)?)?',
        'pulls/\d+(/(comments|commits|files|merge|requested_reviewers|reviews(/.+)?))?',
        'releases(/.+)?',
        'rules/branches/.+',
        'rulesets(/\d+)?',
        '(tarball|zipball)(/.+)?',
    ];

    /**
     * What is written in one repository and reaches into another: an issue below another one, and the changes of the
     * repository a fork was made of.
     */
    private const string FOREIGN_WRITES = '#^(issues/\d+/(sub_issues?|dependencies)(/.+)?|merge-upstream)$#D';

    /**
     * @param  RepositoryAddress  $address
     * @param  string  $rest  what follows the name of the repository; empty for the repository itself
     */
    private function __construct(public readonly RepositoryAddress $address, public readonly string $rest) {}

    /**
     * The repository of the path; none for a path that names none, or only its number.
     *
     * @param  string  $path
     * @return Option<self>
     */
    public static function in(string $path): Option
    {
        if (preg_match('#^repos/([^/]+/[^/]+)(?:/(.+))?$#D', $path, $matches) !== 1) {
            return new None();
        }

        return RepositoryAddress::on(IntegrationManifestData::GIT_HOST, $matches[1])
            ->map(static fn (RepositoryAddress $address): self => new self($address, $matches[2] ?? ''));
    }

    /**
     * Whether the path is about no repository, and may be read by anyone with a login.
     */
    public static function isFree(string $path): bool
    {
        return in_array($path, self::FREE_PATHS, true);
    }

    /**
     * Whether the path gives only texts of this repository.
     */
    public function isReadable(): bool
    {
        return $this->rest === ''
            || preg_match('#^('.implode('|', self::READABLE_PATHS).')$#D', $this->rest) === 1;
    }

    /**
     * Whether a change with these values stays in this repository: no other one is named by its number or its name.
     *
     * @param  array<array-key, mixed>  $values
     * @return bool
     */
    public function isWritableWith(array $values): bool
    {
        return preg_match(self::FOREIGN_WRITES, $this->rest) !== 1
            && ! array_key_exists('head_repo', $values)
            && is_string($values['head'] ?? '');
    }

    /**
     * Who the branch of a new pull request is of, when the values name somebody.
     *
     * @param  array<array-key, mixed>  $values
     * @return Option<string>
     */
    public static function branchOwnerIn(array $values): Option
    {
        $head = (string) ($values['head'] ?? '');

        return Option::when(str_contains($head, ':'), mb_strtolower(explode(':', $head)[0]));
    }
}
