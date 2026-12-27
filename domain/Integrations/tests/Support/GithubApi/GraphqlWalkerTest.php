<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use Domain\Integrations\Dto\GraphqlReach;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Support\GithubApi\GraphqlReader;
use Domain\Integrations\Support\GithubApi\GraphqlTypeRegistry;
use Domain\Integrations\Support\GithubApi\GraphqlWalker;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GraphqlWalker::class)]
final class GraphqlWalkerTest extends EngineTestCase
{
    /**
     * @return array<string, array{string, list<string>, list<string>, list<string>}>
     */
    public static function requests(): array
    {
        return [
            'a repository by its name' => [
                '{ repository(owner: "Acme", name: "Site") { issues(first: 5) { nodes { title } } } }',
                ['acme/site'],
                [],
                [],
            ],
            'two repositories and a search' => [
                '{ a: repository(owner: "acme", name: "site") { id } b: repository(owner: "acme", name: "tools") { id } '
                    .'search(type: ISSUE, query: "repo:acme/shop crash") { issueCount } }',
                ['acme/site', 'acme/tools', 'acme/shop'],
                [],
                [],
            ],
            'a record by its id' => [
                '{ node(id: "PR_1") { ... on PullRequest { reviewThreads(first: 5) { nodes { isResolved } } } } }',
                [],
                ['PR_1'],
                [],
            ],
            'several records' => ['{ nodes(ids: ["I_1", "I_2", "I_1"]) { id } }', [], ['I_1', 'I_2'], []],
            'a branch with its owner' => [
                '{ repository(owner: "acme", name: "site") { defaultBranchRef { compare(headRef: "Bob:main") { status } } } }',
                ['acme/site'],
                [],
                ['bob'],
            ],
            'what is about no repository' => [
                '{ viewer { login } __type(name: "Issue") { fields { name } } }',
                [],
                [],
                [],
            ],
            'a change with an id in every place' => [
                'mutation { createIssue(input: {repositoryId: "R_1", title: "a", labelIds: ["L_1"], milestoneId: "M_1", '
                    .'parentIssueId: "I_1", projectIds: null}) { issue { url } } }',
                [],
                ['R_1', 'L_1', 'M_1', 'I_1'],
                [],
            ],
            'a pull request of somebody else' => [
                'mutation { createPullRequest(input: {repositoryId: "R_1", headRefName: "other:main", '
                    .'headRepositoryId: "R_2"}) { pullRequest { id } } }',
                [],
                ['R_1', 'R_2'],
                ['other'],
            ],
        ];
    }

    /**
     * @param  string  $text
     * @param  list<string>  $repositories
     * @param  list<string>  $recordIds
     * @param  list<string>  $branchOwners
     */
    #[DataProvider('requests')]
    public function test_it_gathers_all_a_request_reaches(
        string $text,
        array $repositories,
        array $recordIds,
        array $branchOwners,
    ): void {
        $reach = $this->reachOf($text);
        $names = array_map(static fn (RepositoryAddress $one): string => $one->fullName(), $reach->repositories);

        $this->assertSame([$repositories, $recordIds, $branchOwners], [
            $names,
            $reach->recordIds,
            $reach->branchOwners,
        ]);
    }

    public function test_a_text_of_another_repository_is_read_as_its_address(): void
    {
        $reach = $this->reachOf('{ repository(owner: "acme", name: "site") { parent { description } '
            .'issue(number: 7) { parent { title above: title } } } }');

        $this->assertContains('description: url', $reach->rewrites);
        $this->assertContains('title: url', $reach->rewrites);
        $this->assertContains('url', $reach->rewrites);
    }

    public function test_users_are_told_apart_from_records(): void
    {
        $reach = $this->reachOf('mutation { addAssigneesToAssignable(input: {assignableId: "I_1", assigneeIds: ["U_1"]}) '
            .'{ clientMutationId } }');

        $this->assertSame([['I_1'], ['U_1']], [$reach->recordIds, $reach->userIds]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function walksAway(): array
    {
        $site = static fn (string $fields): array => ["{ repository(owner: \"acme\", name: \"site\") { {$fields} } }"];
        $pull = static fn (string $fields): array => $site("pullRequest(number: 7) { {$fields} }");
        $issue = static fn (string $fields): array => $site("issue(number: 7) { {$fields} }");

        return [
            'the issues of the first repository' => $site('parent { issues(first: 5) { nodes { title } } }'),
            'the forks' => $site('forks(first: 5) { nodes { name } }'),
            'the repositories of the owner' => $site('owner { ... on Organization { repositories(first: 5) { totalCount } } }'),
            'the key to clone' => $site('tempCloneToken'),
            'the files of the fork' => $pull('headRepository { object(expression: "main:a") { id } }'),
            'the branch of the fork' => $pull('headRef { target { oid } }'),
            'the repository of an issue' => $issue('repository { issues(first: 5) { totalCount } }'),
            'the words of the issue above' => $issue('parent { body }'),
            'the words of the issue above, as an issue' => $issue('parent { ... on Issue { body } }'),
            'the words of an issue it blocks' => $issue('blocking(first: 5) { nodes { comments { totalCount } } }'),
            'the timeline' => $issue('timelineItems(first: 5) { totalCount }'),
            'the pull requests of a commit' => $site('object(oid: "a") { ... on Commit { associatedPullRequests { totalCount } } }'),
            'all the login has' => ['{ viewer { repositories(first: 5) { totalCount } } }'],
            'an organisation' => ['{ organization(login: "acme") { id } }'],
            'a search with a choice' => [
                '{ search(type: ISSUE, query: "repo:acme/site OR repo:acme/other") { issueCount } }',
            ],
            'a search for repositories' => [
                '{ search(type: REPOSITORY, query: "repo:acme/site") { repositoryCount } }',
            ],
            'a search without a repository' => ['{ search(type: ISSUE, query: "crash") { issueCount } }'],
            'a repository without a name' => ['{ repository(owner: "acme") { id } }'],
            'a repository by a list of names' => ['{ repository(owner: ["acme"], name: "site") { id } }'],
            'the addresses its user writes with' => $site('viewerPossibleCommitEmails'),
            'the counts of the login' => ['{ rateLimit { used } }'],
            'a branch in three parts' => $site('defaultBranchRef { compare(headRef: "acme:other:main") { status } }'),
            'a field nobody knows' => $site('somethingNew'),
            'an argument nobody knows' => $site('issue(number: 7, in: "other") { id }'),
            'a record of a type nobody knows' => ['{ node(id: "X") { ... on Gist { description } } }'],
            'a change with a value nobody knows' => [
                'mutation { createIssue(input: {repositoryId: "R_1", agentAssignment: {targetRepositoryId: "R_2"}}) '
                    .'{ issue { id } } }',
            ],
            'a change that gives back too much' => [
                'mutation { addComment(input: {subjectId: "I_1"}) { subject { ... on Issue { body } } } }',
            ],
        ];
    }

    #[DataProvider('walksAway')]
    public function test_a_walk_out_of_the_repository_is_refused(string $text): void
    {
        $this->expectException(IntegrationAccountRefused::class);

        $this->reachOf($text);
    }

    /**
     * What the request reaches.
     */
    private function reachOf(string $text): GraphqlReach
    {
        $operation = GraphqlReader::read($text, []);

        return GraphqlWalker::reachOf($operation, $this->app->make(GraphqlTypeRegistry::class));
    }
}
