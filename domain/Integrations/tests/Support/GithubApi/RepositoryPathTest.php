<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support\GithubApi;

use Domain\Integrations\Support\GithubApi\RepositoryPath;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RepositoryPath::class)]
final class RepositoryPathTest extends EngineTestCase
{
    #[TestWith(['repos/Acme/Shop'])]
    #[TestWith(['repos/acme/shop/issues/7/comments'])]
    #[TestWith(['repos/acme/shop/actions/runs/5/logs'])]
    #[TestWith(['repos/acme/shop/compare/main...next'])]
    #[TestWith(['repos/acme/shop/pulls/3/reviews/9/comments'])]
    public function test_a_path_about_one_repository_is_read(string $path): void
    {
        $found = RepositoryPath::in($path)->get();

        $this->assertSame('acme/shop', $found->address->fullName());
        $this->assertTrue($found->isReadable());
    }

    #[TestWith(['repos/acme/shop/issues/7/timeline'])]
    #[TestWith(['repos/acme/shop/issues/7/events'])]
    #[TestWith(['repos/acme/shop/issues/7/parent'])]
    #[TestWith(['repos/acme/shop/issues/7/sub_issues'])]
    #[TestWith(['repos/acme/shop/events'])]
    #[TestWith(['repos/acme/shop/forks'])]
    #[TestWith(['repos/acme/shop/compare/main...other:main'])]
    public function test_a_path_that_gives_texts_of_other_repositories_is_not_read(string $path): void
    {
        $this->assertFalse(RepositoryPath::in($path)->get()->isReadable());
    }

    #[TestWith(['repositories/42/issues'])]
    #[TestWith(['user/repos'])]
    #[TestWith(['search/issues'])]
    #[TestWith(['repos/acme'])]
    #[TestWith(['repos/acme/..'])]
    public function test_a_path_without_the_name_of_a_repository_is_about_none(string $path): void
    {
        $this->assertTrue(RepositoryPath::in($path)->isEmpty());
        $this->assertFalse(RepositoryPath::isFree($path));
    }
}
