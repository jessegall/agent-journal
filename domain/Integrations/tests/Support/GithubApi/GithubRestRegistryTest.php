<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use App\Engine\Options\Option;
use Domain\Integrations\Support\GithubApi\GithubPath;
use Domain\Integrations\Support\GithubApi\GithubRestRegistry;
use Domain\Integrations\Tests\Support\CallsGithubApi;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Holds every request GitHub documents for its REST API, with every field it may have, against the list of what a chat with
 * chosen repositories may send. The documented ones were made with tools/github-commands/describe.php.
 */
#[TestSubject(GithubRestRegistry::class)]
final class GithubRestRegistryTest extends EngineTestCase
{
    use CallsGithubApi;

    private const string DOCUMENTED = __DIR__.'/../../Fixtures/github-rest-requests.json';

    private const string LISTED = __DIR__.'/../../../resources/github-rest.json';

    private const string REPOSITORY = '/repos/{owner}/{repo}';

    /**
     * What an agent reads that is about no repository, or finds with its words judged.
     */
    private const array FREE = ['GET /', 'GET /rate_limit', 'GET /search/issues', 'GET /user'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->startListedTurn(['*' => Http::response('{}', 200, ['Content-Type' => 'application/json'])]);
    }

    public function test_a_documented_request_is_known_only_when_it_is_named(): void
    {
        $registry = $this->app->make(GithubRestRegistry::class);
        $listed = array_keys(File::json(self::LISTED)['routes']);
        $known = [];

        foreach (array_keys(File::json(self::DOCUMENTED)) as $documented) {
            [$method, $path] = explode(' ', $documented);

            if (! str_starts_with($path, self::REPOSITORY)) {
                continue;
            }

            $rest = str_replace('{archive_format}', 'zip', ltrim(Str::after($path, self::REPOSITORY), '/'));

            if (self::isListed($registry, $method, self::filledIn($rest))) {
                $known[] = trim("{$method} ".self::named($rest));
            }
        }

        // GitHub documents a branch as git/refs/{ref}, of which only those below heads are listed.
        $undocumented = ['DELETE git/refs/{branch}'];

        $this->assertEqualsCanonicalizing(array_values(array_diff($listed, $undocumented)), array_values(array_unique($known)));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function subjects(): array
    {
        return array_map(static fn (string $subject): array => [$subject], array_combine(
            $subjects = ['issues', 'labels', 'milestones', 'pulls', 'comments', 'commits', 'compare', 'releases', 'git', 'search', 'user'],
            $subjects,
        ));
    }

    #[DataProvider('subjects')]
    public function test_a_documented_request_that_is_not_named_never_reaches_github(string $subject): void
    {
        $registry = $this->app->make(GithubRestRegistry::class);
        $start = in_array($subject, ['search', 'user'], true) ? "/{$subject}" : self::REPOSITORY."/{$subject}";

        foreach (array_keys(File::json(self::DOCUMENTED)) as $documented) {
            [$method, $path] = explode(' ', $documented);
            $rest = self::filledIn(ltrim(Str::after($path, self::REPOSITORY), '/'));
            $isOutside = ! str_starts_with("{$path}/", "{$start}/") || in_array($documented, self::FREE, true);

            if ($isOutside || self::isListed($registry, $method, $rest)) {
                continue;
            }

            $address = strtr($path, ['{owner}' => 'acme', '{repo}' => 'site']);

            $this->githubRequest($method, 'api.github.com'.self::filledIn($address), '{}')->assertForbidden();
        }

        $this->assertSame([], $this->requestsWithKey());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function changes(): array
    {
        $listed = json_decode((string) file_get_contents(self::LISTED), associative: true)['routes'];
        $changes = array_filter(array_keys($listed), static fn (string $route): bool => ! str_starts_with($route, 'GET'));

        return array_combine($changes, array_map(static fn (string $route): array => [$route], $changes));
    }

    #[DataProvider('changes')]
    public function test_a_change_holds_only_the_fields_that_are_named(string $route): void
    {
        [$method, $rest] = explode(' ', $route);
        $rest = self::filledIn($rest);
        $takes = File::json(self::LISTED)['routes'][$route]['takes'];
        $path = GithubPath::read($rest)->get();
        $listed = $this->app->make(GithubRestRegistry::class)->routeOf($method, $path)->get();
        $everyField = array_unique(array_merge(...array_values(File::json(self::DOCUMENTED))));

        foreach ([...$everyField, ...$takes, 'made_up'] as $field) {
            $this->assertSame(in_array($field, $takes, true), $listed->holds($field, 'x'), $field);
            $this->assertFalse($listed->holds($field, ['acme/other']), $field);
            $this->assertFalse($listed->holds($field, (object) ['repo' => (object) ['name' => 'other']]), $field);
        }

        $address = "api.github.com/repos/acme/site/{$rest}";
        $record = json_encode(['agent_assignment' => ['target_repo' => 'acme/other']], JSON_THROW_ON_ERROR);

        $this->githubRequest($method, $address, $record)->assertForbidden();
        $this->assertSame([], $this->requestsWithKey());

        $known = json_encode((object) array_fill_keys($takes, 'x'), JSON_THROW_ON_ERROR);

        $this->githubRequest($method, $address, $known)->assertOk();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function strangeAddresses(): array
    {
        return [
            'a space behind the number' => ['POST', 'issues/7 /comments'],
            'a plus before the number' => ['POST', 'issues/+7/comments'],
            'a zero before the number' => ['GET', 'issues/07'],
            'more below a known one' => ['GET', 'issues/7/comments/3/reactions'],
            'a line end' => ['GET', "issues/7\n"],
            'the pull requests of a commit' => ['GET', 'commits/feature/pulls'],
            'an update of a branch' => ['PUT', 'pulls/7/update-branch'],
            'only the head of a response' => ['HEAD', 'issues'],
            'a slash in the name of a workflow' => ['GET', 'actions/workflows/7%2Fruns'],
            'names that follow behind one mark' => ['POST', 'issues%2F7%2Fcomments'],
            'a tag in the place of a branch' => ['DELETE', 'git/refs/tags%2Fv1'],
        ];
    }

    #[DataProvider('strangeAddresses')]
    public function test_an_address_that_only_looks_like_a_named_one_is_unknown(string $method, string $path): void
    {
        $this->assertFalse(self::isListed($this->app->make(GithubRestRegistry::class), $method, $path));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function listedRequests(): array
    {
        $listed = array_keys(json_decode((string) file_get_contents(self::LISTED), associative: true)['routes']);

        return array_combine($listed, array_map(static fn (string $route): array => [$route], $listed));
    }

    #[DataProvider('listedRequests')]
    public function test_what_is_sent_is_what_was_judged_whatever_part_is_written_with_marks(string $route): void
    {
        [$method, $rest] = [...explode(' ', $route), ''];
        $path = rtrim('repos/acme/site/'.self::filledIn($rest), '/');
        $body = $method === 'GET' ? '' : '{}';

        foreach (self::writtenWithMarks($path) as $written) {
            $before = count($this->requestsWithKey());
            $isPassed = $this->githubRequest($method, "api.github.com/{$written}", $body)->isOk();
            $sent = array_slice($this->requestsWithKey(), $before);

            $this->assertCount($isPassed ? 1 : 0, $sent, $written);

            foreach ($sent as $request) {
                $this->assertSame("{$method} https://api.github.com/{$path}", rawurldecode($request), $written);
                $this->assertStringStartsWith("{$method} https://api.github.com/repos/acme/site", $request);
            }
        }
    }

    /**
     * The path with each of its slashes written as a mark, then all of them, and then each letter.
     *
     * @param  string  $path
     * @return list<string>
     */
    private static function writtenWithMarks(string $path): array
    {
        $names = explode('/', $path);
        $ways = [];

        foreach (array_keys(array_slice($names, 1)) as $index) {
            $start = implode('/', array_slice($names, 0, $index + 1));

            $ways[] = $start.'%2F'.implode('/', array_slice($names, $index + 1));
            $ways[] = $start.'%2F'.implode('%2F', array_slice($names, $index + 1));
        }

        $letters = array_map(
            static fn (string $name): string => (string) preg_replace_callback('/./', self::markOf(...), $name),
            $names,
        );

        return [...$ways, implode('/', $letters)];
    }

    /**
     * The letter as a mark in an address.
     *
     * @param  array{string}  $letter
     * @return string
     */
    private static function markOf(array $letter): string
    {
        return '%'.bin2hex($letter[0]);
    }

    /**
     * Whether the request is in the list, by what follows the name of the repository.
     */
    private static function isListed(GithubRestRegistry $registry, string $method, string $rest): bool
    {
        return GithubPath::read($rest)
            ->flatMap(static fn (GithubPath $path): Option => $registry->routeOf($method, $path))
            ->isDefined();
    }

    /**
     * The path with something in each part that is open.
     */
    private static function filledIn(string $path): string
    {
        return (string) preg_replace(
            ['/\{(\w*(?:number|_id|attempt\w*)|number)\}/', '/\{branch\}$/', '/\{\w+\}/'],
            ['7', 'heads/x', 'x'],
            $path,
        );
    }

    /**
     * The path with its open parts named as in the list.
     */
    private static function named(string $path): string
    {
        $isWorkflow = str_starts_with($path, 'actions/workflows/');

        return (string) preg_replace(
            [$isWorkflow ? '/\{workflow_id\}/' : '/\{none\}/', '/\{(\w*(?:number|_id|attempt\w*))\}/', '/\{(path|tag|branch)\}/', '/\{(?!number|path|label)\w+\}/'],
            ['{name}', '{number}', '{path}', '{name}'],
            str_replace('labels/{name}', 'labels/{label}', $path),
        );
    }
}
