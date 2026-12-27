<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use App\Engine\Options\None;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Support\GithubApi\RepositorySearch;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RepositorySearch::class)]
final class RepositorySearchTest extends EngineTestCase
{
    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function heldSearches(): array
    {
        return [
            'one repository' => ['repo:acme/site is:open crash', ['acme/site']],
            'two repositories' => ['repo:acme/site REPO:Acme/Tools', ['acme/site', 'acme/tools']],
            'brackets around the words' => ['( crash hang ) repo:acme/site type:issue', ['acme/site']],
            'brackets against the name' => ['(repo:acme/site)', ['acme/site']],
            'a label of more words' => ['repo:acme/site label:"good first issue" -label:"wait"', ['acme/site']],
            'words between quotes' => ['repo:acme/site "NOT repo:acme/other"', ['acme/site']],
        ];
    }

    /**
     * @param  string  $words
     * @param  list<string>  $names
     */
    #[DataProvider('heldSearches')]
    public function test_it_names_the_repositories_a_search_is_held_to(string $words, array $names): void
    {
        $found = RepositorySearch::repositoriesIn($words)->get();

        $this->assertSame($names, array_map(static fn (RepositoryAddress $one): string => $one->fullName(), $found));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function wideSearches(): array
    {
        return [
            'no repository' => ['is:open crash'],
            'a choice' => ['repo:acme/site OR crash'],
            'a choice in small letters' => ['repo:acme/site or crash'],
            'a choice between repositories' => ['(repo:acme/site)OR(repo:acme/other)'],
            'everything but one' => ['NOT repo:acme/site'],
            'everything but one, short' => ['-repo:acme/site'],
            'an organisation' => ['repo:acme/site org:acme'],
            'a user' => ['repo:acme/site user:ada'],
            'the repository only in a text' => ['"repo:acme/site" crash'],
            'the name in quotes' => ['repo:"acme/site"'],
            'an open text' => ['repo:acme/site "crash'],
            'a mark before a quote' => ['repo:acme/site \" OR crash "'],
            'a quote inside a word' => ['a" OR " repo:acme/site'],
            'a choice between other spaces' => ["x\u{A0}OR\u{A0}y repo:acme/site"],
            'an owner behind another space' => ["repo:acme/site\u{2003}org:acme"],
            'a tab' => ["repo:acme/site\tOR crash"],
            'half a name' => ['repo:acme'],
            'an owner behind a comma' => ['repo:acme/site x,org:acme'],
            'a list of names' => ['repo:acme/site,acme/other'],
            'a name inside another word' => ['label:repo:acme/site'],
        ];
    }

    #[DataProvider('wideSearches')]
    public function test_a_search_that_finds_more_or_is_not_certain_has_none(string $words): void
    {
        $this->assertEquals(new None(), RepositorySearch::repositoriesIn($words));
    }
}
