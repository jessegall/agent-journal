<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Enums\Icon;
use Domain\Integrations\Support\GithubHostSource;
use Domain\Projects\Support\RepositoryHostReader;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(GithubHostSource::class)]
final class GithubHostSourceTest extends EngineTestCase
{
    #[TestWith(['https://github.com/acme/shop.git'])]
    #[TestWith(['git@github.com:acme/shop.git'])]
    public function test_a_repository_at_github_has_its_name_and_its_page_there(string $remote): void
    {
        $host = $this->app->make(RepositoryHostReader::class)->hostOf($remote)->get();

        $this->assertSame(['GitHub', 'acme/shop'], [$host->name, $host->repository]);
        $this->assertSame('https://github.com/acme/shop', $host->href);
        $this->assertTrue($host->icon->is(Icon::Github));
    }

    #[TestWith(['https://git.example.com/acme/shop.git', 'git.example.com/acme/shop'])]
    #[TestWith(['https://git.example.com/mirrors/github.com/acme/shop', 'git.example.com/mirrors/github.com/acme/shop'])]
    #[TestWith(['git@github.com.example.org:acme/shop.git', 'github.com.example.org/acme/shop'])]
    public function test_one_elsewhere_has_none_and_shows_with_its_host(string $remote, string $name): void
    {
        $hosts = $this->app->make(RepositoryHostReader::class);

        $this->assertTrue($hosts->hostOf($remote)->isEmpty());
        $this->assertSame($name, $hosts->nameOf($remote));
    }
}
