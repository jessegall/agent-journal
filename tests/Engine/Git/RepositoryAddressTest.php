<?php

declare(strict_types=1);

namespace Tests\Engine\Git;

use App\Engine\Git\RepositoryAddress;
use PHPUnit\Framework\Attributes\TestWith;
use ReflectionClass;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RepositoryAddress::class)]
final class RepositoryAddressTest extends EngineTestCase
{
    #[TestWith(['https://github.com/Acme/Site.git'])]
    #[TestWith(['https://github.com/acme/site/'])]
    #[TestWith(['https://ada:key@github.com/acme/site'])]
    #[TestWith(['https://github.com/acme/site.git.git'])]
    #[TestWith(['git@github.com:acme/site.git'])]
    #[TestWith(['ssh://git@github.com:22/acme/site.git'])]
    public function test_each_way_to_write_an_address_names_the_same_repository(string $text): void
    {
        $address = RepositoryAddress::read($text)->get();

        $this->assertSame(['github.com', 'acme/site'], [$address->host, $address->fullName()]);
    }

    #[TestWith(['https://git.example.com/Group/sub/Site.git', 'git.example.com', 'Group/sub/Site'])]
    #[TestWith(['https://Git.Example.com:443/group/site', 'git.example.com', 'group/site'])]
    #[TestWith(['https://git.example.com:3000/group/site/', 'git.example.com:3000', 'group/site'])]
    #[TestWith(['git@git.example.com:group/sub/site.git', 'git.example.com', 'group/sub/site'])]
    #[TestWith(['ssh://git@git.example.com:2222/group/site', 'git.example.com', 'group/site'])]
    #[TestWith(['git@git.example.com:2222/group/site.git', 'git.example.com', '2222/group/site'])]
    #[TestWith(['https://dev.example.com/team/shop/_git/site', 'dev.example.com', 'team/shop/_git/site'])]
    public function test_another_server_keeps_its_port_a_deep_path_and_capitals(
        string $text,
        string $host,
        string $repository,
    ): void {
        $address = RepositoryAddress::read($text)->get();

        $this->assertSame([$host, $repository], [$address->host, $address->fullName()]);
        $this->assertTrue($address->equals(RepositoryAddress::on($host, $repository)->get()));
    }

    public function test_a_port_and_capitals_make_another_repository_outside_github(): void
    {
        $address = RepositoryAddress::read('https://git.example.com/acme/site')->get();

        foreach (['https://git.example.com:3000/acme/site', 'https://git.example.com/Acme/site'] as $other) {
            $this->assertFalse($address->equals(RepositoryAddress::read($other)->get()), $other);
        }

        $this->assertFalse(RepositoryAddress::read('https://github.com:8443/acme/site')->get()->isAtGithub());
    }

    #[TestWith(['Acme/Site', 'acme/site'])]
    #[TestWith([' github.com/acme/site ', 'acme/site'])]
    #[TestWith(['git.example.com:3000/group/sub/site', 'git.example.com:3000/group/sub/site'])]
    #[TestWith(['https://git.example.com/acme/site', 'git.example.com/acme/site'])]
    public function test_a_user_types_an_address_without_https(string $text, string $name): void
    {
        $this->assertSame($name, RepositoryAddress::typed($text)->get()->displayName());
    }

    #[TestWith(['acme/site'])]
    #[TestWith(['https://git.example.com/site'])]
    #[TestWith(['https://github.com/acme/.git'])]
    #[TestWith(['https://git.example.com/acme/.git/site'])]
    #[TestWith(['https://git.example.com/group/../site'])]
    #[TestWith(['https://git.example.com/group//site'])]
    #[TestWith(['https://git.example.com/group/sub%2Fsite'])]
    #[TestWith(['https://git.example.com/group/my site'])]
    #[TestWith(['http://github.com/acme/site'])]
    #[TestWith(['https://github.com/acme'])]
    #[TestWith(['https://github.com/acme/site/tree/main'])]
    #[TestWith(['https://github.com/acme/..'])]
    #[TestWith(['https://github.com/acme/site?ref=main'])]
    #[TestWith(['/home/ada/site'])]
    public function test_a_text_that_is_not_the_address_of_one_repository_is_none(string $text): void
    {
        $this->assertTrue(RepositoryAddress::read($text)->isEmpty(), $text);
    }

    public function test_the_name_a_shipped_migration_uses_still_stands_for_the_class(): void
    {
        $moved = new ReflectionClass('Domain\\Integrations\\Dto\\RepositoryAddress');

        $this->assertSame(RepositoryAddress::class, $moved->getName());
    }

    public function test_a_name_on_a_server_becomes_an_address(): void
    {
        $address = RepositoryAddress::on('github.com', 'Acme/Site')->get();

        $this->assertTrue($address->equals(RepositoryAddress::read('https://github.com/acme/site')->get()));
        $this->assertTrue(RepositoryAddress::on('github.com', 'acme')->isEmpty());
    }
}
