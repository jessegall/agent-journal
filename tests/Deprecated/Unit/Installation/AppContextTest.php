<?php

declare(strict_types=1);

namespace Tests\Deprecated\Unit\Installation;

use App\Deprecated\Installation\AppContext;
use App\Deprecated\Installation\Exceptions\InstallationAddressInvalid;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\Installation\FixedVersion;

/**
 * The installation as its address and environment describe it: hosted unless it is reached on this machine, and an
 * address without a host is refused.
 */
final class AppContextTest extends TestCase
{
    /**
     * @return array<string, array{string, string, bool}>
     */
    public static function addresses(): array
    {
        return [
            'a server' => ['https://Journal.Example.com', 'journal.example.com', true],
            'this machine by name' => ['http://localhost:54700', 'localhost', false],
            'this machine by address' => ['http://127.0.0.1:54700', '127.0.0.1', false],
        ];
    }

    #[DataProvider('addresses')]
    public function test_the_host_says_whether_the_journal_is_hosted(string $address, string $host, bool $isHosted): void
    {
        $context = new AppContext($address, 'production', new FixedVersion());

        $this->assertSame([$host, $isHosted, false], [$context->host(), $context->isHosted(), $context->isDevelopment()]);
    }

    public function test_an_address_without_a_host_is_refused(): void
    {
        $context = new AppContext('not an address', 'local', new FixedVersion());

        $this->expectException(InstallationAddressInvalid::class);

        $context->host();
    }

    public function test_a_local_environment_is_a_development_install_and_the_version_is_the_installed_one(): void
    {
        $context = new AppContext('http://localhost', 'local', new FixedVersion());

        $this->assertSame([true, '6.0.0'], [$context->isDevelopment(), $context->version()]);
    }
}
