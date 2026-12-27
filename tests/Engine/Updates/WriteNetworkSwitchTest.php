<?php

declare(strict_types=1);

namespace Tests\Engine\Updates;

use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Updates\Jobs\WriteNetworkSwitch;
use App\Engine\Updates\NetworkAddress;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WriteNetworkSwitch::class)]
final class WriteNetworkSwitchTest extends EngineTestCase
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

    public function test_a_new_journal_opens_on_the_network_before_anybody_looked_at_its_settings(): void
    {
        Bus::dispatchSync(new WriteNetworkSwitch());

        $this->assertSame("on\n", File::get($this->folder.'/network/switch'));
    }

    public function test_a_journal_an_owner_closed_stays_closed(): void
    {
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(NetworkAddress::SETTING, false));

        Bus::dispatchSync(new WriteNetworkSwitch());

        $this->assertSame("off\n", File::get($this->folder.'/network/switch'));
    }

    public function test_a_journal_with_an_address_on_the_internet_gets_no_switch(): void
    {
        config(['app.url' => 'https://journal.example.com']);

        Bus::dispatchSync(new WriteNetworkSwitch());

        $this->assertFileDoesNotExist($this->folder.'/network/switch');
    }
}
