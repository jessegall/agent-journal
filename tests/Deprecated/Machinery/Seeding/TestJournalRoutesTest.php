<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Seeding;

use App\Deprecated\Accounts\Commands\RemoveAccount\RemoveAccountCommand;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Mcp\Servers\JournalServer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\TestCase;

/**
 * The journal sends a named route as the user in place or as a guest, and a signed call as an agent's start or a host,
 * each with only its own credential; the selection in place stays afterwards.
 */
#[TestsMachinery(TestJournal::class)]
final class TestJournalRoutesTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_owner_beats_and_a_guest_after_it_is_sent_to_sign_in(): void
    {
        $this->journal->owner();

        $this->journal->post('actors.presence.heartbeat')->assertNoContent();
        $this->journal->asGuest()->post('actors.presence.heartbeat')->assertRedirect('/login');
    }

    public function test_each_verb_sends_its_method(): void
    {
        $this->journal->owner()->recordCommands();
        $account = $this->journal->createAccount('Work');

        $this->journal->get('accounts.accounts')->assertOk();
        $this->journal->delete('accounts.remove', ['account' => $account->id])->assertRedirect();
        $this->journal->assertDispatched(RemoveAccountCommand::class, ['accountId' => $account->id]);
    }

    public function test_put_sends_a_put_that_a_put_only_route_replies_to(): void
    {
        $this->journal->owner();
        Route::put('/journal-test/put', fn (Request $request) => new Response($request->method()))
            ->middleware('web')
            ->name('journal-test.put');
        Route::getRoutes()->refreshNameLookups();

        $this->journal->put('journal-test.put')->assertOk()->assertContent('PUT');
    }

    public function test_an_admitted_member_reaches_a_member_route_and_no_other(): void
    {
        $this->journal->owner()->user('Sam')->admitInboxMember('Sam')->actAsInboxMember('Sam');

        $this->journal->jsonRoute('POST', 'communication.notifications.read')->assertUnprocessable();
        $this->journal->jsonRoute('POST', 'actors.presence.heartbeat')->assertForbidden();
        $this->assertSame($this->journal->userCalled('Sam')->id, $this->app->make(CurrentActor::class)->actor()->id);
    }

    public function test_an_agent_call_signs_with_its_start_and_an_old_start_is_refused(): void
    {
        $frame = json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'], JSON_THROW_ON_ERROR);
        $this->journal->owner()->idleAgent('Writer')->startSession('Writer', 'First');
        $this->journal->agentCall('First', 'POST', JournalServer::PATH, $frame)->assertOk();

        $this->journal->startSession('Writer', 'Second');

        $this->journal->agentCall('First', 'POST', JournalServer::PATH, $frame)->assertUnauthorized();
        $this->journal->agentCall('Second', 'POST', JournalServer::PATH, $frame)->assertOk();
    }
}
