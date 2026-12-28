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
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ProcessOutputPage::class)]
final class ProcessOutputPageTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    #[WritesRecords('a process that ended long ago, with a page of others after it')]
    public function test_the_process_of_the_address_stands_open_in_the_list_for_an_owner_alone(): void
    {
        $owner = $this->actingOwner();
        $agent = $this->agentActor();
        $processId = $this->backgroundProcessOf($agent, 'chat', 'tests', 'make test');

        DB::table('processes')->where('id', $processId)->update([
            'status' => ProcessStatus::Finished->value,
            'exit_code' => 0,
            'updated_at' => now()->subYear(),
        ]);

        $record = (array) DB::table('processes')->find($processId);

        for ($made = 1; $made <= 25; $made++) {
            DB::table('processes')->insert([
                ...$record,
                'id' => (string) Str::ulid(),
                'tool_call_id' => (string) Str::ulid(),
                'number' => $record['number'] + $made,
                'updated_at' => now(),
            ]);
        }

        $address = route('settings.processes.show', $processId);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->missing('panel.component')
            ->has('processes.items', 21)
            ->where('processes.openedId', $processId)
            ->where('processes.items.20.id', $processId)
            ->where('processes.items.20.command', 'make test')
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
