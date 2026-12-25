<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dto;

use Domain\Projects\Dto\ProjectSource;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ProjectSource::class)]
final class ProjectSourceTest extends EngineTestCase
{
    #[TestWith(['https://github.com/acme/shop.git'])]
    #[TestWith(['git@github.com:acme/shop.git'])]
    public function test_a_repository_on_github_has_its_page_there(string $remote): void
    {
        $this->assertSame('https://github.com/acme/shop', ProjectSource::siteOf($remote)->get());
    }

    #[TestWith(['https://git.example.com/acme/shop.git'])]
    #[TestWith(['https://git.example.com/mirrors/github.com/acme/shop'])]
    #[TestWith(['git@github.com.example.org:acme/shop.git'])]
    public function test_one_elsewhere_has_none_also_with_the_name_of_github_in_its_address(string $remote): void
    {
        $this->assertTrue(ProjectSource::siteOf($remote)->isEmpty());
    }

    #[TestWith(['git@git.example.com:acme/shop.git', 'https://git.example.com/acme/shop.git'])]
    #[TestWith(['ssh://git@git.example.com:2222/acme/shop.git', 'https://git.example.com/acme/shop.git'])]
    #[TestWith(['git@git.example.com:2222/acme/shop.git', 'https://git.example.com/2222/acme/shop.git'])]
    #[TestWith(['https://git.example.com:3000/acme/shop', 'https://git.example.com:3000/acme/shop'])]
    #[TestWith(['https://ada:word@git.example.com/acme/shop', 'https://ada:word@git.example.com/acme/shop'])]
    #[TestWith(['/srv/git/shop.git', '/srv/git/shop.git'])]
    public function test_a_remote_written_for_ssh_is_cloned_on_the_web_and_any_other_as_written(
        string $remote,
        string $address,
    ): void {
        $this->assertSame($address, ProjectSource::webAddressOf($remote));
    }
}
