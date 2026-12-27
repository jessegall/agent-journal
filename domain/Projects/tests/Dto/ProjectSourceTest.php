<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dto;

use Domain\Projects\Dto\ProjectSource;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectSource::class)]
final class ProjectSourceTest extends EngineTestCase
{
    #[TestWith(['https://git.example.com/acme/shop.git'])]
    #[TestWith(['https://ada:word@git.example.com/acme/shop/'])]
    #[TestWith(['git@git.example.com:acme/shop.git'])]
    public function test_a_repository_shows_with_its_host_however_its_address_is_written(string $remote): void
    {
        $this->assertSame('git.example.com/acme/shop', ProjectSource::repositoryOf($remote));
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
