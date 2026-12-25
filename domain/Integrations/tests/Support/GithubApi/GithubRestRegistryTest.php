<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use App\Engine\Options\None;
use Domain\Integrations\Support\GithubApi\GithubRestRegistry;
use Domain\Integrations\Tests\Support\CallsGithubApi;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

/**
 * Holds every request GitHub documents for its REST API, with every field it may have, against the list of what a chat with
 * chosen repositories may send. The documented ones were made with tools/github-commands/describe.php.
 */
#[Tests(GithubRestRegistry::class)]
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

            if ($registry->routeOf($method, self::filledIn($rest))->isDefined()) {
                $known[] = trim("{$method} ".self::named($rest));
            }
        }

        // GitHub documents a branch as git/refs/{ref}, of which only those below heads are named here.
        $undocumented = ['DELETE git/refs/heads/{path}'];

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

            if ($isOutside || $registry->routeOf($method, $rest)->isDefined()) {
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
        $listed = $this->app->make(GithubRestRegistry::class)->routeOf($method, $rest)->get();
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
        ];
    }

    #[DataProvider('strangeAddresses')]
    public function test_an_address_that_only_looks_like_a_named_one_is_unknown(string $method, string $path): void
    {
        $this->assertEquals(new None(), $this->app->make(GithubRestRegistry::class)->routeOf($method, $path));
    }

    /**
     * The path with something in each part that is open.
     */
    private static function filledIn(string $path): string
    {
        return (string) preg_replace(['/\{(\w*(?:number|_id|attempt\w*)|number)\}/', '/\{\w+\}/'], ['7', 'x'], $path);
    }

    /**
     * The path with its open parts named as in the list.
     */
    private static function named(string $path): string
    {
        $isWorkflow = str_starts_with($path, 'actions/workflows/');

        return (string) preg_replace(
            [$isWorkflow ? '/\{workflow_id\}/' : '/\{none\}/', '/\{(\w*(?:number|_id|attempt\w*))\}/', '/\{(path|tag|branch)\}/', '/\{(?!number|path)\w+\}/'],
            ['{name}', '{number}', '{path}', '{name}'],
            $path,
        );
    }
}
