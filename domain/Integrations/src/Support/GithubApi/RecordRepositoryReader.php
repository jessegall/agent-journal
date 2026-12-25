<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\GraphqlReach;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\RelayGithubApiRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Support\IntegrationSecretReader;

/**
 * Finds in which repository each record stands that a GraphQL request names by its id. The agent gets nothing of what
 * GitHub gives back.
 */
final readonly class RecordRepositoryReader
{
    /**
     * The most ids GitHub looks up at once.
     */
    private const int MAX_IDS = 100;

    /**
     * Who may be named, to give them work: users, bots and teams, and beside them a type of issue.
     */
    private const array USERS = ['Bot', 'IssueType', 'Mannequin', 'Organization', 'Team', 'User'];

    /**
     * The records whose repository is known.
     */
    private const array RECORDS = [
        'CheckRun',
        'Commit',
        'CommitComment',
        'Issue',
        'IssueComment',
        'Label',
        'Milestone',
        'PullRequest',
        'PullRequestReview',
        'PullRequestReviewComment',
        'PullRequestReviewThread',
        'Release',
    ];

    public function __construct(
        private ChatAccess $access,
        private IntegrationSecretReader $credentials,
        private GithubApiRelay $relay,
    ) {}

    /**
     * The repositories of the records the request names by their ids, each once.
     *
     * @param  RelayGithubApiRequest  $request
     * @param  IntegrationAccount  $account
     * @param  GraphqlReach  $reach
     * @return list<RepositoryAddress>
     *
     * @throws IntegrationAccountRefused when one of them cannot be found
     */
    public function repositoriesOf(RelayGithubApiRequest $request, IntegrationAccount $account, GraphqlReach $reach): array
    {
        $ids = [...$reach->recordIds, ...$reach->userIds];

        if ($ids === []) {
            return [];
        }

        $nodes = $this->nodesOf($request, $account, $ids);
        $repositories = [];

        foreach (array_slice($nodes, 0, count($reach->recordIds)) as $node) {
            $repository = Option::fromValue($node['nameWithOwner'] ?? $node['repository']['nameWithOwner'] ?? null)
                ->flatMap(RepositoryAddress::on(IntegrationManifestData::GIT_HOST, ?))
                ->getOrThrow(IntegrationAccountRefused::recordsNotListed());

            $repositories[$repository->fullName()] = $repository;
        }

        foreach (array_slice($nodes, count($reach->recordIds)) as $node) {
            if (! in_array($node['__typename'] ?? null, self::USERS, true)) {
                throw IntegrationAccountRefused::recordsNotListed();
            }
        }

        return array_values($repositories);
    }

    /**
     * What GitHub has by each id, in their order.
     *
     * @param  RelayGithubApiRequest  $request
     * @param  IntegrationAccount  $account
     * @param  list<string>  $ids
     * @return list<mixed>
     */
    private function nodesOf(RelayGithubApiRequest $request, IntegrationAccount $account, array $ids): array
    {
        if (count($ids) > self::MAX_IDS) {
            throw IntegrationAccountRefused::recordsNotListed();
        }

        $token = $this->credentials->open($this->access->permitToLookUp($account), RelayGithubApiRequest::API_HOST);

        $body = json_encode([
            'query' => self::question(),
            'variables' => ['ids' => $ids],
        ], JSON_THROW_ON_ERROR);

        $nodes = $this->relay->graphqlResponseTo($request, $token, $body)->json('data.nodes');

        if (! is_array($nodes) || count($nodes) !== count($ids)) {
            throw IntegrationAccountRefused::recordsNotListed();
        }

        return array_values($nodes);
    }

    /**
     * The question for the repository of each id.
     */
    private static function question(): string
    {
        $records = array_map(
            static fn (string $type): string => "... on {$type} { repository { nameWithOwner } }",
            self::RECORDS,
        );

        return 'query ($ids: [ID!]!) { nodes(ids: $ids) { __typename ... on Repository { nameWithOwner } '
            .implode(' ', $records).' } }';
    }
}
