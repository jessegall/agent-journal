<?php

declare(strict_types=1);

namespace Domain\Integrations\Support\GithubApi;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Dto\GithubRestRoute;
use Domain\Integrations\Dto\GraphqlType;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Filesystem\Filesystem;
use stdClass;

/**
 * Every request to GitHub's REST API that a chat with a list of repositories may make about one of them, with the fields
 * it may hold and what may come back. What is not in the list is refused, and a field of a response that is not is left out.
 */
#[Singleton]
final class GithubRestRegistry
{
    /**
     * What GitHub says when it refuses a request.
     */
    public const string PROBLEM = 'Problem';

    /**
     * A response nothing is shown of.
     */
    public const string NOTHING = 'Nothing';

    public const string ISSUES = 'Issues';

    public const string ASSET = 'Asset';

    public const string USER = 'User';

    private const string FILE = __DIR__.'/../../../resources/github-rest.json';

    /**
     * What stands for the last names of a path, whatever they are.
     */
    private const string ANY_PATH = '{path}';

    /**
     * What stands for the last names of a path when they name a branch, such as heads/main.
     */
    private const string BRANCH = '{branch}';

    /**
     * What stands for one name in a path, with what may stand there.
     */
    private const array OPEN_NAMES = [
        '{number}' => '#^[1-9]\d*$#D',
        '{name}' => '#^[^/]+$#D',
        '{label}' => '#^.+$#Du',
    ];

    /**
     * The names a request may give in its address.
     *
     * @var list<string>
     */
    private readonly array $queries;

    /**
     * @var array<string, GithubRestRoute>
     */
    private readonly array $routes;

    /**
     * @var array<string, GraphqlType>
     */
    private readonly array $types;

    public function __construct(Filesystem $files)
    {
        $list = $files->json(self::FILE);

        $this->queries = $list['queries'];
        $this->routes = array_map(GithubRestRoute::listed(...), $list['routes']);
        $this->types = array_map(GraphqlType::from(...), $list['types']);
    }

    /**
     * What is known of the request; none for one that is not in the list.
     *
     * @param  string  $method
     * @param  GithubPath  $path  what follows the name of the repository, empty for the repository itself
     * @return Option<GithubRestRoute>
     */
    public function routeOf(string $method, GithubPath $path): Option
    {
        $names = [$method, ...$path->names];

        foreach ($this->routes as $listed => $route) {
            if (self::isListedAs(explode(' ', strtr($listed, '/', ' ')), $names)) {
                return new Some($route);
            }
        }

        return new None();
    }

    /**
     * Whether the method and the names of a path are the listed ones, name by name.
     *
     * @param  list<string>  $listed
     * @param  list<string>  $names
     * @return bool
     */
    private static function isListedAs(array $listed, array $names): bool
    {
        foreach ($listed as $index => $open) {
            $rest = array_slice($names, $index);

            if ($rest === []) {
                return false;
            }

            if ($open === self::ANY_PATH) {
                return true;
            }

            if ($open === self::BRANCH) {
                return str_starts_with(implode('/', $rest), 'heads/');
            }

            if (! self::isNamed($open, $rest[0])) {
                return false;
            }
        }

        return count($listed) === count($names);
    }

    /**
     * Whether the name is the listed one, or one that may stand in its place.
     */
    private static function isNamed(string $listed, string $name): bool
    {
        if (array_key_exists($listed, self::OPEN_NAMES)) {
            return preg_match(self::OPEN_NAMES[$listed], $name) === 1;
        }

        return $listed === $name;
    }

    /**
     * Whether a request may give a value with the name in its address.
     */
    public function takesQuery(string $name): bool
    {
        return in_array($name, $this->queries, true);
    }

    /**
     * The value with only what may be shown of its type: a record, or a list of them.
     *
     * @param  string  $type
     * @param  mixed  $value
     * @return mixed
     */
    public function cut(string $type, mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map($this->cut($type, ?), $value);
        }

        if ($value instanceof stdClass) {
            return $this->cutRecord($this->types[$type], $value);
        }

        return null;
    }

    /**
     * The record with the fields of its type alone.
     */
    private function cutRecord(GraphqlType $type, stdClass $record): stdClass
    {
        $shown = new stdClass();

        foreach (get_object_vars($record) as $name => $value) {
            if (array_key_exists($name, $type->links)) {
                $shown->{$name} = $this->cut($type->links[$name], $value);
            } elseif (in_array($name, $type->values, true) && self::isPlain($value)) {
                $shown->{$name} = $value;
            }
        }

        return $shown;
    }

    /**
     * Whether the value holds no record.
     */
    private static function isPlain(mixed $value): bool
    {
        if (is_array($value)) {
            return array_all($value, is_scalar(?));
        }

        return $value === null || is_scalar($value);
    }
}
