<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\GraphqlReach;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Http\Requests\RelayGithubApiRequest;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Support\IntegrationSecretReader;
use Illuminate\Support\Arr;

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
     * The repositories of the records the request names by their ids, each once; none when one of them cannot be found.
     *
     * @param  RelayGithubApiRequest  $request
     * @param  IntegrationAccount  $account
     * @param  GraphqlReach  $reach
     * @return Option<list<RepositoryAddress>>
     */
    public function repositoriesOf(
        RelayGithubApiRequest $request,
        IntegrationAccount $account,
        GraphqlReach $reach,
    ): Option {
        $ids = [...$reach->recordIds, ...$reach->userIds];
        $nodes = $this->nodesOf($request, $account, $ids);

        if (count($nodes) !== count($ids)) {
            return new None();
        }

        $records = array_slice($nodes, 0, count($reach->recordIds));
        $users = array_slice($nodes, count($reach->recordIds));

        if (! array_all($users, self::isUser(...))) {
            return new None();
        }

        $heads = array_intersect($reach->recordIds, $reach->headIds);

        return self::addressesOf([...$records, ...array_map(
            static fn (int $index): mixed => $records[$index]['headRepository'] ?? null,
            array_keys($heads),
        )]);
    }

    /**
     * The repository each record stands in, each once; none when one does not say.
     *
     * @param  list<mixed>  $records
     * @return Option<list<RepositoryAddress>>
     */
    private static function addressesOf(array $records): Option
    {
        $repositories = [];

        foreach ($records as $record) {
            $name = $record['nameWithOwner'] ?? $record['repository']['nameWithOwner'] ?? null;
            $found = Option::fromValue($name)->flatMap(RepositoryAddress::on(IntegrationManifestData::GIT_HOST, ?));

            if ($found->isEmpty()) {
                return new None();
            }

            $repositories[$found->get()->fullName()] = $found->get();
        }

        return new Some(array_values($repositories));
    }

    /**
     * Whether the record is somebody who may be named.
     */
    private static function isUser(mixed $record): bool
    {
        return in_array($record['__typename'] ?? null, self::USERS, true);
    }

    /**
     * What GitHub has by each id, in their order; empty for more ids than it looks up at once.
     *
     * @param  RelayGithubApiRequest  $request
     * @param  IntegrationAccount  $account
     * @param  list<string>  $ids
     * @return list<mixed>
     */
    private function nodesOf(RelayGithubApiRequest $request, IntegrationAccount $account, array $ids): array
    {
        if ($ids === [] || count($ids) > self::MAX_IDS) {
            return [];
        }

        $token = $this->credentials->open($this->access->permitToLookUp($account), RelayGithubApiRequest::API_HOST);

        $body = json_encode([
            'query' => self::question(),
            'variables' => ['ids' => $ids],
        ], JSON_THROW_ON_ERROR);

        return array_values(Arr::wrap($this->relay->graphqlResponseTo($request, $token, $body)->json('data.nodes')));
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

        $records[] = '... on PullRequest { headRepository { nameWithOwner } }';

        return 'query ($ids: [ID!]!) { nodes(ids: $ids) { __typename ... on Repository { nameWithOwner } '
            .implode(' ', $records).' } }';
    }
}
