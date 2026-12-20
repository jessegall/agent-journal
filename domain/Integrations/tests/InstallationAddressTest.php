<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests;

use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Exceptions\InstallationAddressRefused;
use Domain\Integrations\Support\InstallationAddress;

#[EngineTest(InstallationAddress::class)]
final class InstallationAddressTest extends EngineTestCase
{
    public function test_a_link_starts_at_the_journal_s_public_address_whatever_host_asked(): void
    {
        $address = new InstallationAddress('https://journal.example.com');

        $actual = $address->route('integrations.show', [
            'integration' => 'abc',
        ]);

        $this->assertSame('https://journal.example.com/integrations/abc', $actual);
    }

    public function test_plain_http_is_allowed_only_on_this_machine(): void
    {
        $local = new InstallationAddress('http://localhost:54700');

        $actual = $local->route('integrations.show', [
            'integration' => 'abc',
        ]);

        $this->assertSame('http://localhost:54700/integrations/abc', $actual);

        foreach ([
            'http://journal.example.com',
            'https://user:pass@journal.example.com',
            'https://journal.example.com/sub',
            'https://journal.example.com/?a=1',
            'journal.example.com',
        ] as $origin) {
            $this->assertThrows(fn () => new InstallationAddress($origin)->route('integrations.index'), InstallationAddressRefused::class);
        }
    }
}
