<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Settings\SettingDeclaration;
use App\Engine\Updates\NetworkAddress;
use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(NetworkAddress::class)]
final class NetworkAddressTest extends EngineTestCase
{
    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-updates-'.bin2hex(random_bytes(4));

        config(['journal.updates.folder' => $this->folder, 'app.url' => 'http://localhost:54700']);
    }

    public function test_the_pages_are_open_until_an_owner_closes_them(): void
    {
        $this->assertTrue($this->declaration()->default);
    }

    public function test_the_switch_shows_the_address_the_host_opened(): void
    {
        $this->assertStringContainsString('https://journal.local', $this->declaration()->description);

        $this->report('https://journal-2.local');

        $this->assertStringContainsString('https://journal-2.local', $this->declaration()->description);
    }

    #[TestWith(['ports'])]
    #[TestWith(['journal'])]
    #[TestWith(['docker'])]
    public function test_the_switch_says_what_keeps_the_pages_closed(string $reported): void
    {
        $open = $this->declaration()->description;

        $this->report($reported);

        $address = $this->app->make(NetworkAddress::class);

        $this->assertNotSame($open, $this->declaration()->description);
        $this->assertStringNotContainsString('https://', $this->declaration()->description);
        $this->assertTrue($address->opened()->isEmpty());
    }

    public function test_a_journal_with_an_address_on_the_internet_has_no_such_switch(): void
    {
        config(['app.url' => 'https://journal.example.com']);

        $this->assertSame([], $this->app->make(NetworkAddress::class)->declarations());
    }

    /**
     * Writes what the host leaves for the journal.
     */
    private function report(string $text): void
    {
        File::ensureDirectoryExists($this->folder.'/reports/network');
        File::put($this->folder.'/reports/network/address', $text.PHP_EOL);
    }

    private function declaration(): SettingDeclaration
    {
        [$declaration] = $this->app->make(NetworkAddress::class)->declarations();

        return $declaration;
    }
}
