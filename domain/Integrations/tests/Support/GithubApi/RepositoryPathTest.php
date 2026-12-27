<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use App\Engine\Options\None;
use Domain\Integrations\Support\GithubApi\GithubPath;
use Domain\Integrations\Support\GithubApi\RepositoryPath;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RepositoryPath::class)]
final class RepositoryPathTest extends EngineTestCase
{
    #[TestWith(['repos/Acme/Site', ''])]
    #[TestWith(['repos/acme/site/issues/7', 'issues/7'])]
    public function test_it_names_the_repository_and_what_follows(string $path, string $rest): void
    {
        $found = GithubPath::read($path)->flatMap(RepositoryPath::in(...))->get();

        $this->assertSame(['acme/site', $rest], [$found->address->fullName(), $found->rest->written()]);
        $this->assertSame(mb_strtolower("https://api.github.com/{$path}"), $found->addressAt('api.github.com'));
    }

    #[TestWith(['repos/acme/site%2Freleases%2F1'])]
    #[TestWith(['repos%2Facme%2Fsite/releases/tags/issues/7/parent'])]
    #[TestWith(['repositories/1/issues'])]
    #[TestWith(['repos/acme'])]
    #[TestWith(['user/repos'])]
    #[TestWith([''])]
    public function test_a_path_without_the_name_of_a_repository_is_about_none(string $path): void
    {
        $this->assertEquals(new None(), GithubPath::read($path)->flatMap(RepositoryPath::in(...)));
    }
}
