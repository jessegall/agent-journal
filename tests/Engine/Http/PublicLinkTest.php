<?php

declare(strict_types=1);

namespace Tests\Engine\Http;

use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Http\PublicLink;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\NamedHostResolver;

#[TestSubject(PublicLink::class)]
final class PublicLinkTest extends EngineTestCase
{
    public function test_a_public_https_address_is_tied_to_the_address_that_was_checked(): void
    {
        $link = PublicLink::of('https://api.example/v1', new NamedHostResolver(['api.example' => ['93.184.215.14']]));

        $this->assertSame('api.example:443:93.184.215.14', $link->pinned());
    }

    /**
     * Addresses a service may not have.
     *
     * @return array<string, array{list<string>}>
     */
    public static function innerAddresses(): array
    {
        return [
            'none' => [[]],
            'this machine' => [['127.0.0.1']],
            'a private network' => [['192.168.1.4']],
            'the cloud that runs it' => [['169.254.169.254']],
            'a provider network' => [['100.64.0.1']],
            'one public, one private' => [['93.184.215.14', '10.0.0.1']],
            'private, written as IPv6' => [['::ffff:10.0.0.1']],
            'private, behind a translation' => [['64:ff9b::a00:1']],
            'a local IPv6 address' => [['fd00::1']],
            'many at once' => [['224.0.0.1']],
        ];
    }

    /**
     * @param  list<string>  $addresses
     */
    #[DataProvider('innerAddresses')]
    public function test_a_host_that_leads_anywhere_inside_is_refused(array $addresses): void
    {
        $this->expectException(PublicAddressRefused::class);

        PublicLink::of('https://api.example/v1', new NamedHostResolver(['api.example' => $addresses]));
    }

    /**
     * Addresses that are no plain https address.
     *
     * @return array<string, array{string}>
     */
    public static function unsupportedAddresses(): array
    {
        return [
            'without https' => ['http://api.example/v1'],
            'another port' => ['https://api.example:8443/v1'],
            'with a user' => ['https://user@api.example/v1'],
            'a number' => ['https://93.184.215.14/v1'],
        ];
    }

    public function test_a_server_may_have_a_port_of_its_own_and_is_as_public(): void
    {
        $url = 'https://api.example:8443/v1';
        $link = PublicLink::ofServer($url, new NamedHostResolver(['api.example' => ['93.184.215.14']]));

        $this->assertSame('api.example:8443:93.184.215.14', $link->pinned());
        $this->expectException(PublicAddressRefused::class);

        PublicLink::ofServer($url, new NamedHostResolver(['api.example' => ['192.168.1.4']]));
    }

    #[DataProvider('unsupportedAddresses')]
    public function test_only_a_plain_https_address_is_taken(string $url): void
    {
        $this->expectException(PublicAddressRefused::class);

        PublicLink::of($url, new NamedHostResolver(['api.example' => ['93.184.215.14']]));
    }
}
