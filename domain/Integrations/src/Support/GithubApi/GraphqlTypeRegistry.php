<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Dto\GraphqlType;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Filesystem\Filesystem;

/**
 * What may follow on what in a GraphQL request for the repositories of a list: what the GitHub command line reads, and
 * what agents read beside it. A type with Link in its name stands for another repository and has no text of it.
 */
#[Singleton]
final class GraphqlTypeRegistry
{
    /**
     * Where a request begins.
     */
    public const string QUERY = 'Query';

    /**
     * What a change gives back.
     */
    public const string PAYLOAD = 'Payload';

    /**
     * The description of GitHub's API itself, which is free to read.
     */
    public const string SCHEMA = 'Schema';

    /**
     * What a field with a plain value leads to.
     */
    public const string VALUE = '(value)';

    public const string ISSUE = 'Issue';

    public const string PULL_REQUEST = 'PullRequest';

    public const string REPOSITORY = 'Repository';

    private const string FILE = __DIR__.'/../../../resources/github-graphql.json';

    /**
     * The end of the name of a list of records, which GitHub gives by its pages.
     */
    private const string LIST = '*';

    /**
     * The end of the name of one position in such a list.
     */
    private const string EDGE = '+';

    /**
     * @var array<string, GraphqlType>
     */
    private readonly array $types;

    public function __construct(Filesystem $files)
    {
        $this->types = array_map(GraphqlType::from(...), $files->json(self::FILE));
    }

    /**
     * What the field of the type leads to; none for a field that may not be read.
     *
     * @param  string  $type
     * @param  string  $field
     * @return Option<string>
     */
    public function targetOf(string $type, string $field): Option
    {
        if ($type === self::SCHEMA) {
            return new Some(self::SCHEMA);
        }

        if ($field === '__typename') {
            return new Some(self::VALUE);
        }

        if (str_ends_with($type, self::LIST)) {
            return self::targetOfList(mb_rtrim($type, self::LIST), $field);
        }

        if (str_ends_with($type, self::EDGE)) {
            return self::targetOfEdge(mb_rtrim($type, self::EDGE), $field);
        }

        return $this->find($type)->flatMap(self::targetIn(?, $field));
    }

    /**
     * The field that is read instead of a text of another repository, such as its address for a title; none for a field
     * that is read as it is.
     *
     * @param  string  $type
     * @param  string  $field
     * @return Option<string>
     */
    public function replacementOf(string $type, string $field): Option
    {
        return $this->find($type)->flatMap(
            static fn (GraphqlType $found): Option => Option::fromArraysValue($found->replaced, $field),
        );
    }

    /**
     * What the type is for records of the one GitHub names so; none when those may not be read there.
     *
     * @param  string  $type
     * @param  string  $name
     * @return Option<string>
     */
    public function narrowed(string $type, string $name): Option
    {
        if ($name === $type) {
            return new Some($type);
        }

        return $this->find($type)->flatMap(
            static fn (GraphqlType $found): Option => Option::fromArraysValue($found->narrowed, $name),
        );
    }

    /**
     * The type with the name.
     *
     * @param  string  $type
     * @return Option<GraphqlType>
     */
    private function find(string $type): Option
    {
        return Option::fromArraysValue($this->types, $type);
    }

    /**
     * What the field of a type leads to.
     *
     * @param  GraphqlType  $type
     * @param  string  $field
     * @return Option<string>
     */
    private static function targetIn(GraphqlType $type, string $field): Option
    {
        if (in_array($field, $type->values, true)) {
            return new Some(self::VALUE);
        }

        return Option::fromArraysValue($type->links, $field);
    }

    /**
     * What the field of a list of records leads to.
     *
     * @param  string  $type
     * @param  string  $field
     * @return Option<string>
     */
    private static function targetOfList(string $type, string $field): Option
    {
        return match ($field) {
            'totalCount', 'issueCount' => new Some(self::VALUE),
            'pageInfo' => new Some('PageInfo'),
            'nodes' => new Some($type),
            'edges' => new Some($type.self::EDGE),
            default => new None(),
        };
    }

    /**
     * What the field of one position in a list leads to.
     *
     * @param  string  $type
     * @param  string  $field
     * @return Option<string>
     */
    private static function targetOfEdge(string $type, string $field): Option
    {
        return match ($field) {
            'cursor' => new Some(self::VALUE),
            'node' => new Some($type),
            default => new None(),
        };
    }
}
