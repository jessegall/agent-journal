<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use App\Engine\Options\None;
use Domain\Integrations\Support\GithubApi\RepositoryPath;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RepositoryPath::class)]
final class RepositoryPathTest extends EngineTestCase
{
    #[TestWith(['repos/Acme/Site', ''])]
    #[TestWith(['repos/acme/site/issues/7', 'issues/7'])]
    public function test_it_names_the_repository_and_what_follows(string $path, string $rest): void
    {
        $found = RepositoryPath::in($path)->get();

        $this->assertSame(['acme/site', $rest], [$found->address->fullName(), $found->rest]);
    }

    #[TestWith(['repositories/1/issues'])]
    #[TestWith(['repos/acme'])]
    #[TestWith(['user/repos'])]
    #[TestWith([''])]
    public function test_a_path_without_the_name_of_a_repository_is_about_none(string $path): void
    {
        $this->assertEquals(new None(), RepositoryPath::in($path));
    }
}
