<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Models\Process;
use App\Http\Pages\Settings\ProcessOutputPage;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ProcessOutputPage::class)]
final class ProcessOutputPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    #[WritesRecords('a process that ended, after which Docker would have to start its agent')]
    public function test_a_process_opens_what_it_printed_beside_the_list_for_an_owner_alone(): void
    {
        $owner = $this->actingOwner();

        $processId = $this->backgroundProcessOf($this->agentActor(), 'chat', 'tests', 'make test');

        DB::table('processes')->where('id', $processId)->update([
            'status' => ProcessStatus::Finished->value,
            'exit_code' => 0,
            'output' => 'All passed',
        ]);

        $address = route('settings.processes.show', $processId);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('panel.openKey', 'output')
            ->where('panel.closeHref', route('settings.processes'))
            ->where('processOutput.process.name', 'tests')
            ->where('processOutput.command', 'make test')
            ->where('processOutput.output', 'All passed')
            ->where('processes.items.0.href', $address)
            ->etc());

        $this->actor();
        $this->withExceptionHandling();

        $this->get($address)->assertRedirect(route('settings.processes'));
    }

    #[WritesRecords('a run for something that is no chat')]
    public function test_a_process_that_no_chat_holds_has_this_page_as_its_address(): void
    {
        $processId = $this->backgroundProcessOf($this->agentActor(), 'chat', 'tests', 'make test');

        DriverRun::query()->update(['subject' => 'project:none']);

        $address = Process::query()->findOrFail($processId)->address();

        $this->assertSame(route('settings.processes.show', $processId), $address);
    }
}
