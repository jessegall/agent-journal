<?php

declare(strict_types=1);

namespace Tools\GithubCommands;

use Domain\Integrations\Dto\GraphqlSelection;
use Domain\Integrations\Support\GithubApi\GraphqlReader;
use Domain\Integrations\Support\GithubApi\GraphqlTokenizer;
use stdClass;
use ZipArchive;

/**
 * Makes up what GitHub gives back about the repository acme/site, so each command goes on to its last request.
 */
final class MadeUpGithub
{
    private const string API = 'https://api.github.com/repos/acme/site';

    private const string PAGE = 'https://github.com/acme/site';

    private const string TIME = '2026-01-02T03:04:05Z';

    /**
     * What a union or a contract is here, where the first of its members does not do.
     */
    private const array CHOSEN_MEMBERS = [
        'RepositoryOwner' => 'Organization',
        'IssueOrPullRequest' => 'PullRequest',
        'SearchResultItem' => 'PullRequest',
        'Node' => 'PullRequest',
        'Actor' => 'User',
        'Assignee' => 'User',
        'RequestedReviewer' => 'User',
    ];

    /**
     * @var list<string>
     */
    private array $tokens = [];

    /**
     * @param  GithubSchema  $schema
     * @param  string  $folder  where it may write a file
     * @param  string  $command  the command that makes the requests
     */
    public function __construct(
        private readonly GithubSchema $schema,
        private readonly string $folder,
        private readonly string $command,
    ) {}

    /**
     * The status and the text of the response to a GraphQL request.
     *
     * @param  array{query: string, variables?: array<string, mixed>|null}  $body
     * @return array{int, string}
     */
    public function graphql(array $body): array
    {
        $operation = GraphqlReader::read($body['query'], $body['variables'] ?? [])->get();

        $this->tokens = GraphqlTokenizer::tokensOf($body['query'])->get();

        $data = $this->record($operation->selections, $operation->isChange ? 'Mutation' : 'Query');

        return [200, (string) json_encode(['data' => $data])];
    }

    /**
     * The status and the text of the response at an address; a file is a packed one.
     *
     * @param  string  $method
     * @param  string  $path
     * @param  bool  $isDiff
     * @return array{int, string}
     */
    public function rest(string $method, string $path, bool $isDiff): array
    {
        $isSent = $method === 'POST';

        return match (true) {
            $isDiff => [200, "diff --git a/a b/a\n"],
            $method === 'DELETE', preg_match('#/(dispatches|rerun[\w-]*|cancel)$#', $path) === 1 => [204, ''],
            str_ends_with($path, '/logs') => [200, $this->packed('test/1_step.txt')],
            str_ends_with($path, '/zip') => [200, $this->packed('a.txt')],
            default => [$isSent ? 201 : 200, (string) json_encode($this->restRecord($method, $path))],
        };
    }

    /**
     * What stands at the address.
     *
     * @param  string  $method
     * @param  string  $path
     * @return array<array-key, mixed>
     */
    private function restRecord(string $method, string $path): array
    {
        $isRead = $method === 'GET';

        return match (true) {
            str_starts_with($path, 'search/') => [
                'total_count' => 0,
                'incomplete_results' => false,
                'items' => [],
            ],
            $path === 'user' => [
                'login' => 'ada',
                'id' => 1,
            ],
            str_ends_with($path, '/jobs') => [
                'total_count' => 1,
                'jobs' => [$this->job()],
            ],
            str_contains($path, '/actions/jobs/') => $this->job(),
            str_ends_with($path, '/artifacts') => [
                'total_count' => 1,
                'artifacts' => [[
                    'id' => 9,
                    'name' => 'dist',
                    'archive_download_url' => self::API.'/actions/artifacts/9/zip',
                    'expired' => false,
                ]],
            ],
            preg_match('#/actions/runs/\d+$#', $path) === 1 => $this->run(),
            str_ends_with($path, '/runs') => [
                'total_count' => 1,
                'workflow_runs' => [$this->run()],
            ],
            str_ends_with($path, '/actions/workflows') => [
                'total_count' => 1,
                'workflows' => [$this->workflow()],
            ],
            str_contains($path, '/actions/workflows/') => $this->workflow(),
            preg_match('#/rulesets/\d+$#', $path) === 1 => [
                'id' => 4,
                'name' => 'Main',
                'target' => 'branch',
                'source_type' => 'Repository',
                'source' => 'acme/site',
                'enforcement' => 'active',
            ],
            str_ends_with($path, '/caches') => [
                'total_count' => 0,
                'actions_caches' => [],
            ],
            str_contains($path, '/releases/assets/'), str_ends_with($path, '/assets') => [
                'id' => 5,
                'name' => 'a.txt',
            ],
            str_contains($path, '/releases') => $this->release(),
            str_contains($path, '/contents/') => [
                'type' => 'file',
                'encoding' => 'base64',
                'content' => base64_encode("on:\n  workflow_dispatch:\n"),
            ],
            str_ends_with($path, '/readme') => [
                'encoding' => 'base64',
                'content' => '',
                'name' => 'README.md',
            ],
            str_contains($path, '/pulls/') => [
                'number' => 7,
                'html_url' => self::PAGE.'/pull/7',
            ],
            $isRead => [],
            default => [
                'id' => 1,
                'name' => 'new',
                'color' => 'aaaaaa',
                'html_url' => self::PAGE,
            ],
        };
    }

    /**
     * What a request reads of a record of the type, by the names the request gives its fields.
     *
     * @param  list<GraphqlSelection>  $selections
     * @param  string  $type
     * @return array<string, mixed>|stdClass
     */
    private function record(array $selections, string $type): array|stdClass
    {
        $values = [];

        foreach ($selections as $selection) {
            if (! $selection->isFragment()) {
                $values[$this->nameOf($selection)] = $this->value($selection, $type);

                continue;
            }

            $wanted = $selection->onType->getOrElse($type);

            if ($wanted === $type || in_array($type, $this->schema->membersOf($wanted), true)) {
                $values = array_replace_recursive($values, (array) $this->record($selection->selections, $type));
            }
        }

        if ($values !== []) {
            return $values;
        }

        return new stdClass();
    }

    /**
     * The name the response gives the field: the one written before it, or that of the field.
     */
    private function nameOf(GraphqlSelection $selection): string
    {
        $isRenamed = ($this->tokens[$selection->position - 1] ?? '') === ':';

        if ($isRenamed) {
            return $this->tokens[$selection->position - 2];
        }

        return $selection->name;
    }

    /**
     * The value of a field of the type.
     */
    private function value(GraphqlSelection $selection, string $type): mixed
    {
        if ($selection->name === '__typename') {
            return $type;
        }

        if ($selection->name === '__type') {
            return $this->description($selection);
        }

        $written = $this->schema->typeOf($type, $selection->name);
        $name = trim($written, '[]!');

        $isNoneYet = $type === 'PullRequestConnection' && $selection->name === 'nodes' && $this->isFor('pr create');

        if ($isNoneYet) {
            return [];
        }

        $value = $selection->selections === []
            ? $this->plain($name, $selection->name, $type)
            : $this->record($selection->selections, $this->memberOf($name));

        if (str_starts_with($written, '[')) {
            return [$value];
        }

        return $value;
    }

    /**
     * How GitHub describes one of its types.
     *
     * @param  GraphqlSelection  $selection
     * @return array<string, mixed>
     */
    private function description(GraphqlSelection $selection): array
    {
        $name = (string) $selection->arguments['name'];
        $response = [];

        foreach ($selection->selections as $wanted) {
            $names = $wanted->name === 'enumValues' ? $this->schema->choicesOf($name) : $this->schema->fieldsOf($name);
            $keys = array_map(static fn (GraphqlSelection $key): string => $key->name, $wanted->selections);

            $response[$this->nameOf($wanted)] = array_map(
                static fn (string $one): array => array_replace(array_fill_keys($keys, []), ['name' => $one]),
                $names,
            );
        }

        return $response;
    }

    /**
     * What a record of the type is here.
     */
    private function memberOf(string $type): string
    {
        if ($type === 'IssueOrPullRequest' && $this->isFor('issue')) {
            return 'Issue';
        }

        return self::CHOSEN_MEMBERS[$type] ?? $this->schema->membersOf($type)[0] ?? $type;
    }

    /**
     * A plain value of the type for the field.
     */
    private function plain(string $type, string $field, string $owner): mixed
    {
        $isReopened = $this->isFor('issue reopen') || $this->isFor('pr reopen');
        $choices = $this->schema->choicesOf($type);

        return match (true) {
            $field === 'state' && $isReopened => 'CLOSED',
            $field === 'isDraft' => $this->isFor('pr ready') && ! str_contains($this->command, '--undo'),
            $field === 'mergeStateStatus' => $this->isFor('pr update-branch') ? 'BEHIND' : 'CLEAN',
            $field === 'mergeable' => 'MERGEABLE',
            $field === 'viewerPermission' => 'WRITE',
            $choices !== [] => array_find(['OPEN', 'COMPLETED', 'SUCCESS'], $this->isAmong($choices, ?)) ?? $choices[0],
            $field === 'login' => $owner === 'Organization' ? 'acme' : 'ada',
            $field === 'name' && $owner === 'Repository' => 'site',
            $field === 'nameWithOwner' => 'acme/site',
            $field === 'headRefName' => 'feature',
            $field === 'baseRefName' => 'main',
            $type === 'Int' => in_array($field, ['number', 'databaseId'], true) ? 7 : 1,
            $type === 'Float' => 1.0,
            $type === 'BigInt' => '7',
            $type === 'Boolean' => str_starts_with($field, 'viewerCan') || $field === 'hasIssuesEnabled',
            in_array($type, ['DateTime', 'GitTimestamp', 'PreciseDateTime'], true) => self::TIME,
            $type === 'GitObjectID' => str_repeat('a', 40),
            $type === 'URI' => self::PAGE.'/issues/7',
            $type === 'ID' => "ID_{$field}",
            $field === 'endCursor' => null,
            default => $field === 'name' ? 'name' : 'text',
        };
    }

    /**
     * Whether the word is one of the choices.
     *
     * @param  list<string>  $choices
     * @param  string  $word
     * @return bool
     */
    private function isAmong(array $choices, string $word): bool
    {
        return in_array($word, $choices, true);
    }

    /**
     * Whether the command begins with the words.
     */
    private function isFor(string $words): bool
    {
        return str_starts_with($this->command, "{$words} ");
    }

    /**
     * A packed file with one small file in it.
     */
    private function packed(string $name): string
    {
        $path = "{$this->folder}/packed.zip";
        $archive = new ZipArchive();

        $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $archive->addFromString($name, self::TIME." a line\n");
        $archive->close();

        return (string) file_get_contents($path);
    }

    /**
     * @return array<string, mixed>
     */
    private function release(): array
    {
        return [
            'id' => 3,
            'tag_name' => 'v1',
            'name' => 'v1',
            'html_url' => self::PAGE.'/releases/tag/v1',
            'url' => self::API.'/releases/3',
            'upload_url' => 'https://uploads.github.com/repos/acme/site/releases/3/assets{?name,label}',
            'author' => ['login' => 'ada'],
            'published_at' => self::TIME,
            'created_at' => self::TIME,
            'assets' => [[
                'id' => 5,
                'name' => 'a.txt',
                'url' => self::API.'/releases/assets/5',
                'size' => 1,
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function run(): array
    {
        return [
            'id' => 11,
            'name' => 'CI',
            'display_title' => 'CI',
            'head_branch' => 'main',
            'head_sha' => str_repeat('a', 40),
            'run_attempt' => 1,
            'event' => 'push',
            'status' => 'completed',
            'conclusion' => 'failure',
            'workflow_id' => 21,
            'created_at' => self::TIME,
            'updated_at' => self::TIME,
            'run_started_at' => self::TIME,
            'jobs_url' => self::API.'/actions/runs/11/jobs',
            'logs_url' => self::API.'/actions/runs/11/logs',
            'url' => self::API.'/actions/runs/11',
            'html_url' => self::PAGE.'/actions/runs/11',
            'head_commit' => [
                'id' => 'a',
                'message' => 'm',
            ],
            'head_repository' => [
                'name' => 'site',
                'owner' => ['login' => 'acme'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function job(): array
    {
        return [
            'id' => 31,
            'run_id' => 11,
            'name' => 'test',
            'status' => 'completed',
            'conclusion' => 'failure',
            'started_at' => self::TIME,
            'completed_at' => self::TIME,
            'html_url' => self::PAGE.'/actions/runs/11/job/31',
            'run_url' => self::API.'/actions/runs/11',
            'steps' => [[
                'name' => 'step',
                'number' => 1,
                'status' => 'completed',
                'conclusion' => 'failure',
            ]],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function workflow(): array
    {
        return [
            'id' => 21,
            'name' => 'CI',
            'path' => '.github/workflows/ci.yml',
            'state' => 'active',
        ];
    }
}
