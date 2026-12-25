<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dto;

use Domain\Integrations\Dto\RepositoryAddress;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RepositoryAddress::class)]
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

    #[TestWith(['acme/site'])]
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

    public function test_a_name_on_a_server_becomes_an_address(): void
    {
        $address = RepositoryAddress::on('github.com', 'Acme/Site')->get();

        $this->assertTrue($address->equals(RepositoryAddress::read('https://github.com/acme/site')->get()));
        $this->assertTrue(RepositoryAddress::on('github.com', 'acme')->isEmpty());
    }
}
