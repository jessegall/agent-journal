<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Git\RepositoryAddress;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\Dto\GraphqlOperation;
use Domain\Integrations\Dto\GraphqlReach;
use Domain\Integrations\Dto\GraphqlSelection;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Illuminate\Support\Arr;

/**
 * Walks through a GraphQL request and gathers what it reaches: every repository it names and every id. It refuses a
 * field that may not be read.
 */
final class GraphqlWalker
{
    /**
     * The name under which the response gives the repository of an issue or a pull request, for the journal alone.
     */
    public const string REPOSITORY = 'journalRepository';

    /**
     * The name under which the response gives how GitHub names a repository now, for the journal alone.
     */
    public const string NAME = 'journalName';

    /**
     * The arguments that only choose among the records of a field.
     */
    private const array PLAIN_ARGUMENTS = [
        'after',
        'baseRefName',
        'before',
        'expression',
        'filterBy',
        'first',
        'followRenames',
        'headRefName',
        'includeDeprecated',
        'includeParents',
        'labels',
        'last',
        'name',
        'number',
        'oid',
        'orderBy',
        'path',
        'qualifiedName',
        'query',
        'refPrefix',
        'since',
        'states',
        'tagName',
        'until',
    ];

    /**
     * What a change takes that names no record.
     */
    private const array PLAIN_INPUTS = [
        'actorLogins',
        'authorEmail',
        'baseRefName',
        'body',
        'botLogins',
        'clientMutationId',
        'color',
        'commitBody',
        'commitHeadline',
        'commitOID',
        'content',
        'description',
        'draft',
        'event',
        'expectedHeadOid',
        'issueTemplate',
        'line',
        'maintainerCanModify',
        'mergeMethod',
        'name',
        'oid',
        'path',
        'position',
        'resolutionReason',
        'side',
        'startLine',
        'startSide',
        'state',
        'stateReason',
        'subjectType',
        'teamSlugs',
        'title',
        'union',
        'updateMethod',
        'userLogins',
    ];

    /**
     * What a change takes that is the id of a record.
     */
    private const array RECORD_INPUTS = [
        'assignableId',
        'duplicateIssueId',
        'headRepositoryId',
        'id',
        'inReplyTo',
        'issueId',
        'labelIds',
        'labelableId',
        'milestoneId',
        'parentIssueId',
        'pullRequestId',
        'pullRequestReviewId',
        'pullRequestReviewThreadId',
        'repositoryId',
        'subjectId',
        'threadId',
    ];

    /**
     * What a change takes that is the id of a user, or of a type of issue.
     */
    private const array USER_INPUTS = ['actorIds', 'assigneeIds', 'botIds', 'issueTypeId', 'teamIds', 'userIds'];

    /**
     * What a change takes that holds more of the same, such as the comments of a review.
     */
    private const array NESTED_INPUTS = ['comments', 'threads'];

    /**
     * The change that writes in the repository a pull request comes from, and not in the one it stands in.
     */
    private const string UPDATED_BRANCH = 'updatePullRequestBranch';

    /**
     * What the journal has a search say of itself, so its count is known under any name.
     */
    public const string FOUND = 'journalFound';

    /**
     * What a search may look for.
     */
    private const array SEARCHED = ['ISSUE', 'ISSUE_ADVANCED'];

    /**
     * @var array<string, RepositoryAddress>
     */
    private array $repositories = [];

    /**
     * @var array<string, string>
     */
    private array $recordIds = [];

    /**
     * @var array<string, string>
     */
    private array $userIds = [];

    /**
     * @var array<string, string>
     */
    private array $branchOwners = [];

    /**
     * @var list<string>
     */
    private array $headIds = [];

    /**
     * @var array<int, string>
     */
    private array $rewrites = [];

    private function __construct(private readonly GraphqlTypeRegistry $types) {}

    /**
     * What the request reaches.
     *
     * @param  GraphqlOperation  $operation
     * @param  GraphqlTypeRegistry  $types
     * @return GraphqlReach
     *
     * @throws IntegrationAccountRefused for a request with a field that may not be read
     */
    public static function reachOf(GraphqlOperation $operation, GraphqlTypeRegistry $types): GraphqlReach
    {
        $walker = new self($types);

        if ($operation->isChange) {
            $walker->walkChanges($operation->selections);
        } else {
            $walker->walk($operation->selections, GraphqlTypeRegistry::QUERY);
        }

        return $walker->reach();
    }

    /**
     * What was gathered.
     */
    private function reach(): GraphqlReach
    {
        $headIds = array_unique($this->headIds);

        return new GraphqlReach(
            array_values($this->repositories),
            array_values($this->recordIds),
            array_values($this->userIds),
            array_values($this->branchOwners),
            $this->rewrites,
            array_values($headIds),
        );
    }

    /**
     * Goes through what each change takes and what it gives back.
     *
     * @param  list<GraphqlSelection>  $changes
     */
    private function walkChanges(array $changes): void
    {
        foreach ($changes as $change) {
            $input = $change->argument('input');

            $isKnown = is_array($input) && count($change->arguments) === 1;

            if ($change->isFragment() || ! $isKnown) {
                throw IntegrationAccountRefused::unplaced("Mutation.{$change->name}");
            }

            $this->readInput($input, $change->name);

            if ($change->name === self::UPDATED_BRANCH) {
                $this->headIds = [...$this->headIds, ...self::textsIn($input['pullRequestId'] ?? null)];
            }

            $this->walk($change->selections, GraphqlTypeRegistry::PAYLOAD);
        }
    }

    /**
     * Gathers the ids in what a change takes. A value nobody gave says nothing.
     *
     * @param  array<array-key, mixed>  $input
     * @param  string  $change
     */
    private function readInput(array $input, string $change): void
    {
        foreach ($input as $name => $value) {
            $isEmpty = $value === null || $value === [];

            if ($isEmpty || in_array($name, self::PLAIN_INPUTS, true)) {
                continue;
            }

            match (true) {
                $name === 'headRefName' => $this->keepBranch($value),
                in_array($name, self::RECORD_INPUTS, true) => $this->keepRecordIds($value),
                in_array($name, self::USER_INPUTS, true) => $this->keepUserIds($value),
                in_array($name, self::NESTED_INPUTS, true) => $this->readInputs($value, $change),
                default => throw IntegrationAccountRefused::unplaced("{$change}.{$name}"),
            };
        }
    }

    /**
     * Gathers the ids in a list of what a change takes.
     */
    private function readInputs(mixed $inputs, string $change): void
    {
        foreach (Arr::wrap($inputs) as $input) {
            throw_unless(is_array($input), IntegrationAccountRefused::unplaced($change));

            $this->readInput($input, $change);
        }
    }

    /**
     * Goes through what a request reads of a type.
     *
     * @param  list<GraphqlSelection>  $selections
     * @param  string  $type
     */
    private function walk(array $selections, string $type): void
    {
        foreach ($selections as $selection) {
            match ($selection->isFragment()) {
                true => $this->walkFragment($selection, $type),
                false => $this->walkField($selection, $type),
            };
        }
    }

    /**
     * Goes through what a request reads of records of one type alone.
     */
    private function walkFragment(GraphqlSelection $selection, string $type): void
    {
        $name = $selection->onType->getOrElse($type);
        $refused = IntegrationAccountRefused::unplaced("{$type}.{$name}");
        $narrowed = $this->types->narrowed($type, $name)->getOrThrow($refused);

        $this->walk($selection->selections, $narrowed);
    }

    /**
     * Goes through a field: what it names, and what a request reads of what it leads to.
     */
    private function walkField(GraphqlSelection $field, string $type): void
    {
        foreach ($this->types->replacementOf($type, $field->name) as $replacement) {
            $this->rewrites[$field->position] = $field->isRenamed ? $replacement : "{$field->name}: {$replacement}";

            return;
        }

        $refused = IntegrationAccountRefused::unplaced("{$type}.{$field->name}");

        $target = $this->types->targetOf($type, $field->name)->getOrThrow($refused);

        if ($target === GraphqlTypeRegistry::SCHEMA) {
            return;
        }

        throw_if($target === GraphqlTypeRegistry::VALUE && $field->selections !== [], $refused);

        $this->readArguments($field, $type);
        $this->requestRepositories($field, $target);
        $this->walk($field->selections, $target);
    }

    /**
     * Gathers what the arguments of a field name.
     */
    private function readArguments(GraphqlSelection $field, string $type): void
    {
        $plain = self::PLAIN_ARGUMENTS;

        if ($type === GraphqlTypeRegistry::QUERY) {
            $this->readQueryField($field);

            $plain = [...$plain, 'owner', 'type'];
        }

        foreach ($field->argumentsBeside($plain) as $name => $value) {
            match ($name) {
                'headRef' => $this->keepBranch($value),
                'id', 'ids', 'pullRequestId' => $this->keepRecordIds($value),
                default => throw IntegrationAccountRefused::unplaced("{$type}.{$field->name}({$name})"),
            };
        }
    }

    /**
     * Keeps the repository or the search a field of the query itself names.
     */
    private function readQueryField(GraphqlSelection $field): void
    {
        if ($field->name === 'repository') {
            $this->keepRepository($field->argument('owner'), $field->argument('name'));
        }

        if ($field->name === 'search') {
            $this->readSearch($field->arguments);
        }
    }

    /**
     * Has the response name the repository of each issue and pull request of the field, the name a repository has now, and
     * which records are searches.
     */
    private function requestRepositories(GraphqlSelection $field, string $target): void
    {
        $types = match (true) {
            $field->selections === [] => [],
            $target === GraphqlTypeRegistry::ISSUE => ['Issue'],
            $target === GraphqlTypeRegistry::PULL_REQUEST => ['PullRequest'],
            in_array($target, ['Node', 'Work', 'Found'], true) => ['Issue', 'PullRequest'],
            default => [],
        };

        $repository = self::REPOSITORY;

        $texts = array_map(
            static fn (string $name): string => "... on {$name} { {$repository} : repository { nameWithOwner } }",
            $types,
        );

        if ($target === GraphqlTypeRegistry::REPOSITORY) {
            $texts[] = implode(':', [self::NAME, 'nameWithOwner']);
        }

        if ($target === 'Found*') {
            $texts[] = implode(':', [self::FOUND, '__typename']);
        }

        if ($texts !== []) {
            $this->rewrites[$field->opening] = '{ '.implode(' ', $texts);
        }
    }

    /**
     * Keeps the repository with this owner and name.
     */
    private function keepRepository(mixed $owner, mixed $name): void
    {
        if (! is_string($owner) || ! is_string($name)) {
            throw IntegrationAccountRefused::unplaced('Query.repository');
        }

        $address = RepositoryAddress::on(IntegrationManifestData::GIT_HOST, "{$owner}/{$name}");

        $this->keepAddresses('Query.repository', $address->map(Arr::wrap(...)));
    }

    /**
     * Keeps the repositories a search is held to.
     *
     * @param  array<string, mixed>  $arguments
     */
    private function readSearch(array $arguments): void
    {
        $words = $arguments['query'] ?? null;

        if (! is_string($words) || ! in_array($arguments['type'] ?? null, self::SEARCHED, true)) {
            throw IntegrationAccountRefused::unplaced('Query.search');
        }

        $this->keepAddresses('Query.search', RepositorySearch::repositoriesIn($words));
    }

    /**
     * Keeps the repositories, which have to be certain.
     *
     * @param  string  $field
     * @param  Option<list<RepositoryAddress>>  $addresses
     */
    private function keepAddresses(string $field, Option $addresses = new None()): void
    {
        foreach ($addresses->getOrThrow(IntegrationAccountRefused::unplaced($field)) as $address) {
            $this->repositories[$address->fullName()] = $address;
        }
    }

    /**
     * Keeps who the branch is of when it names somebody.
     */
    private function keepBranch(mixed $branch): void
    {
        if (! is_string($branch) || substr_count($branch, ':') > 1) {
            throw IntegrationAccountRefused::unplaced('headRefName');
        }

        if (str_contains($branch, ':')) {
            $owner = mb_strtolower(explode(':', $branch)[0]);

            $this->branchOwners[$owner] = $owner;
        }
    }

    /**
     * Keeps the ids of records.
     */
    private function keepRecordIds(mixed $ids): void
    {
        $this->recordIds = [...$this->recordIds, ...self::keyedIds($ids)];
    }

    /**
     * Keeps the ids of users, bots and teams.
     */
    private function keepUserIds(mixed $ids): void
    {
        $this->userIds = [...$this->userIds, ...self::keyedIds($ids)];
    }

    /**
     * The ids in the value, each under a key that stays a text.
     *
     * @param  mixed  $ids
     * @return array<string, string>
     */
    private static function keyedIds(mixed $ids): array
    {
        $keyed = [];

        foreach (self::textsIn($ids) as $id) {
            $keyed["id {$id}"] = $id;
        }

        return $keyed;
    }

    /**
     * The ids in the value, which is one or a list of them.
     *
     * @param  mixed  $ids
     * @return list<string>
     */
    private static function textsIn(mixed $ids): array
    {
        $listed = array_values(Arr::wrap($ids));
        $texts = array_values(array_filter($listed, is_string(...)));

        throw_if($texts !== $listed, IntegrationAccountRefused::unplaced('id'));

        return $texts;
    }
}
