<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\RepositoryGrant;
use Domain\Integrations\Support\GithubApi\ListedGraphqlRelay;
use Domain\Integrations\Tests\Support\CallsGithubApi;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ListedGraphqlRelay::class)]
final class ListedGraphqlRelayTest extends EngineTestCase
{
    use CallsGithubApi;

    /**
     * Where GitHub finds each id.
     */
    private const array RECORDS = [
        'I_site' => ['repository' => ['nameWithOwner' => 'acme/site']],
        'I_other' => ['repository' => ['nameWithOwner' => 'acme/other']],
        'P_fork' => [
            'repository' => ['nameWithOwner' => 'acme/site'],
            'headRepository' => ['nameWithOwner' => 'ada/site'],
        ],
        'P_site' => [
            'repository' => ['nameWithOwner' => 'acme/site'],
            'headRepository' => ['nameWithOwner' => 'acme/site'],
        ],
        'R_site' => ['nameWithOwner' => 'acme/site'],
        'U_bob' => ['__typename' => 'User'],
    ];

    /**
     * What GitHub gives back to all but the request for ids.
     *
     * @var array<string, mixed>
     */
    private array $response = ['data' => []];

    private int $status = 200;

    protected function setUp(): void
    {
        parent::setUp();

        $this->startListedTurn([
            'api.github.com/graphql' => fn (Request $sent) => Http::response($this->responseTo($sent), $this->status),
            'api.github.com/repos/ada/site' => Http::response(['parent' => ['full_name' => 'acme/site']]),
        ]);
    }

    public function test_a_repository_of_the_list_is_asked_with_the_words_that_were_read(): void
    {
        $this->response = ['data' => ['repository' => [
            'journalName' => 'Acme/Site',
            'issue' => [
                'journalRepository' => ['nameWithOwner' => 'Acme/Site'],
                'title' => 'Crash',
                'parent' => ['title' => 'https://github.com/acme/other/issues/1'],
            ],
        ]]];

        $this->graphqlRequest(
            'query ($name: String!) { repository(owner: "acme", name: $name) { issue(number: 7) { title parent { title } } } }',
            ['name' => 'site'],
        )
            ->assertOk()
            ->assertExactJson(['data' => ['repository' => ['issue' => [
                'title' => 'Crash',
                'parent' => ['title' => 'https://github.com/acme/other/issues/1'],
            ]]]]);

        $repository = 'journalRepository : repository { nameWithOwner }';

        $this->assertSame(
            'query ( $ name : String ! ) { repository ( owner : "acme" name : $ name ) { journalName:nameWithOwner '
                ."issue ( number : 7 ) { ... on Issue { {$repository} } title parent { title: url } } } }",
            $this->sentQueries()[0],
        );
    }

    /**
     * @return array<string, array{string, array<string, mixed>}>
     */
    public static function requestsPastTheList(): array
    {
        $issue = 'nodes { title }';

        return [
            'another repository' => ['{ repository(owner: "acme", name: "other") { id } }', []],
            'another repository in a variable' => [
                'query ($r: String!) { repository(owner: "acme", name: $r) { id } }',
                ['r' => 'other'],
            ],
            'another repository beside the own one' => [
                '{ a: repository(owner: "acme", name: "site") { id } b: repository(owner: "acme", name: "other") { id } }',
                [],
            ],
            'another repository in a fragment' => [
                '{ ...A } fragment A on Query { repository(owner: "acme", name: "other") { id } }',
                [],
            ],
            'the issues of the first repository' => [
                "{ repository(owner: \"acme\", name: \"site\") { parent { issues(first: 5) { {$issue} } } } }",
                [],
            ],
            'a search in both' => [
                '{ search(type: ISSUE, query: "repo:acme/site repo:acme/other") { issueCount } }',
                [],
            ],
            'a name of the journal' => ['{ repository(owner: "acme", name: "site") { journalName: description } }', []],
            'two requests in one' => ['query A { viewer { login } } query B { viewer { login } }', []],
        ];
    }

    /**
     * @param  string  $query
     * @param  array<string, mixed>  $variables
     */
    #[DataProvider('requestsPastTheList')]
    public function test_what_reaches_past_the_list_is_refused_before_a_key_is_used(string $query, array $variables): void
    {
        $this->graphqlRequest($query, $variables)->assertForbidden();

        $this->assertSame([], $this->requestsWithKey());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function requestsWithForeignIds(): array
    {
        return [
            'a record that is read' => ['{ node(id: "I_other") { ... on Issue { title } } }'],
            'one of several' => ['{ nodes(ids: ["I_site", "I_other"]) { id } }'],
            'one that is not there' => ['{ node(id: "I_nothing") { id } }'],
            'a comment' => ['mutation { addComment(input: {subjectId: "I_other", body: "a"}) { clientMutationId } }'],
            'a label' => [
                'mutation { addLabelsToLabelable(input: {labelableId: "I_site", labelIds: ["I_other"]}) { clientMutationId } }',
            ],
            'a record in the place of somebody' => [
                'mutation { addAssigneesToAssignable(input: {assignableId: "I_site", assigneeIds: ["I_other"]}) '
                    .'{ clientMutationId } }',
            ],
            'a check of another pull request' => [
                '{ repository(owner: "acme", name: "site") { pullRequest(number: 7) { statusCheckRollup { contexts(first: 5) '
                    .'{ nodes { ... on CheckRun { isRequired(pullRequestId: "I_other") } } } } } } }',
            ],
        ];
    }

    #[DataProvider('requestsWithForeignIds')]
    public function test_a_foreign_id_is_looked_up_and_nothing_else_is_sent(string $query): void
    {
        $this->graphqlRequest($query)
            ->assertForbidden()
            ->assertExactJson(['message' => __('integrations.account_refused.records_not_listed')]);

        $this->assertSame([], $this->sentQueries());
    }

    public function test_a_change_in_a_repository_of_the_list_is_made(): void
    {
        $this->graphqlRequest('mutation ($i: [ID!]) { addAssigneesToAssignable(input: {assignableId: "I_site", assigneeIds: $i}) '
            .'{ clientMutationId } }', ['i' => ['U_bob']])->assertOk();

        $this->assertCount(1, $this->sentQueries());
        $this->assertCount(2, $this->requestsWithKey());
    }

    public function test_a_pull_request_from_the_branch_of_somebody_else_is_refused(): void
    {
        $mutation = static fn (string $branch): string => 'mutation { createPullRequest(input: {repositoryId: "R_site", title: "a", '
            ."baseRefName: \"main\", headRefName: \"{$branch}\"}) { pullRequest { url } } }";

        $this->graphqlRequest($mutation('other:main'))->assertForbidden();

        $this->assertSame([], $this->sentQueries());

        $this->graphqlRequest($mutation('acme:feature'))->assertOk();
    }

    public function test_a_branch_of_a_fork_passes_once_the_fork_is_on_the_list_too(): void
    {
        $mutation = 'mutation { createPullRequest(input: {repositoryId: "R_site", headRefName: "ada:main"}) '
            .'{ pullRequest { url } } }';

        $this->graphqlRequest($mutation)->assertForbidden();
        $this->listIn($this->chatId, 'ada/site');
        $this->graphqlRequest($mutation)->assertOk();
        $this->graphqlRequest(str_replace('ada:main', 'ada:other:main', $mutation))->assertForbidden();
    }

    public function test_a_branch_is_updated_only_where_the_pull_request_comes_from_the_list(): void
    {
        $mutation = static fn (string $id): string => 'mutation { updatePullRequestBranch(input: {pullRequestId: '
            ."\"{$id}\"}) { clientMutationId } }";

        $this->graphqlRequest($mutation('P_fork'))->assertForbidden();
        $this->assertSame([], $this->sentQueries());

        $this->graphqlRequest($mutation('P_site'))->assertOk();
    }

    #[TestWith(['query ($n: Int!) { repository(owner: "acme", name: "site") { found: issue(number: $n) { title } } }'])]
    #[TestWith(['query ($n: Int!) { ...F } fragment F on Query { repository(owner: "acme", name: "site") { ...G } } '
        .'fragment G on Repository { found: issue(number: $n) { title } }'])]
    public function test_an_issue_that_moved_to_another_repository_answers_as_one_that_is_not_there(string $query): void
    {

        $this->response = ['data' => ['repository' => [
            'journalName' => 'acme/site',
            'found' => [
                'journalRepository' => ['nameWithOwner' => 'acme/other'],
                'title' => 'Secret',
            ],
        ]]];

        $moved = $this->graphqlRequest($query, ['n' => 7])->assertOk()->getContent();

        $this->response = [
            'data' => ['repository' => [
                'journalName' => 'acme/site',
                'found' => null,
            ]],
            'errors' => [[
                'type' => 'NOT_FOUND',
                'path' => ['repository', 'found'],
                'locations' => [['line' => 1, 'column' => 80]],
                'message' => 'Could not resolve to an Issue with the number of 7.',
            ]],
        ];

        $this->assertSame($this->graphqlRequest($query, ['n' => 7])->assertOk()->getContent(), $moved);
        $this->assertStringNotContainsString('Secret', $moved);
        $this->assertStringContainsString('Could not resolve to an Issue with the number of 7.', $moved);
    }

    public function test_an_issue_in_a_list_that_stands_in_another_repository_is_refused_whole(): void
    {
        $this->response = ['data' => ['search' => ['nodes' => [[
            'journalRepository' => ['nameWithOwner' => 'acme/other'],
            'title' => 'Secret',
        ]]]]];

        $query = '{ search(type: ISSUE, query: "repo:acme/site") { nodes { ... on Issue { title } } } }';

        $this->assertStringNotContainsString('Secret', $this->graphqlRequest($query)->assertForbidden()->getContent());
    }

    public function test_the_address_somebody_merges_with_never_leaves_github(): void
    {
        $this->graphqlRequest('{ repository(owner: "acme", name: "site") { pullRequest(number: 7) { '
            .'autoMergeRequest { authorEmail mergeMethod } } } }')->assertOk();

        $this->assertStringContainsString('authorEmail: __typename', $this->sentQueries()[0]);
    }

    public function test_what_is_about_no_repository_passes(): void
    {
        $this->response = ['data' => ['viewer' => ['login' => 'ada']]];

        $this->graphqlRequest('{ viewer { login } }')->assertOk()->assertExactJson($this->response);
    }

    public function test_an_account_somebody_lent_reaches_that_repository_and_what_gh_asks_first(): void
    {
        $chatId = $this->chatOf($this->bob);
        $address = RepositoryAddress::on('github.com', 'acme/site')->get();

        $this->startTurnIn($chatId);
        $this->seedAsCommand(fn () => ChatRepository::create($chatId, $this->bob->actorId(), $address));
        $this->graphqlRequest('{ __type(name: "Issue") { fields { name } } }')->assertForbidden();

        $this->seedAsCommand(fn () => RepositoryGrant::create($this->account, $address));

        $this->graphqlRequest('{ __type(name: "Issue") { fields { name } } }')->assertOk();
        $this->graphqlRequest('{ node(id: "I_site") { ... on Issue { title } } }')->assertOk();
        $this->graphqlRequest('{ node(id: "I_other") { ... on Issue { title } } }')->assertForbidden();
    }

    public function test_a_login_github_no_longer_takes_is_refused_by_its_name(): void
    {
        $this->status = 401;

        $this->graphqlRequest('{ viewer { login } }')
            ->assertForbidden()
            ->assertExactJson([
                'message' => __('integrations.prompts.github_api.sign_in', ['name' => self::FAKE_LOGIN]),
            ]);
    }

    /**
     * What GitHub gives back: where the ids stand, or what the test says.
     *
     * @param  Request  $sent
     * @return array<string, mixed>
     */
    private function responseTo(Request $sent): array
    {
        $ids = $sent->data()['variables']['ids'] ?? null;

        if ($ids === null) {
            return $this->response;
        }

        $nodes = array_map(static fn (string $id): array|null => self::RECORDS[$id] ?? null, $ids);

        return ['data' => ['nodes' => $nodes]];
    }

    /**
     * The queries GitHub got, without those for ids.
     *
     * @return list<string>
     */
    private function sentQueries(): array
    {
        return Http::recorded(static fn (Request $sent): bool => str_ends_with($sent->url(), '/graphql'))
            ->map(static fn (array $pair): array => $pair[0]->data())
            ->reject(static fn (array $body): bool => isset($body['variables']['ids']))
            ->map(static fn (array $body): string => $body['query'])
            ->values()
            ->all();
    }
}
