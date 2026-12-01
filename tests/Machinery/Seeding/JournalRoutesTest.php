<?php

declare(strict_types=1);

namespace Tests\Machinery\Seeding;

use App\Accounts\Commands\RemoveAccount\RemoveAccountCommand;
use App\Actors\Contracts\CurrentActor;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The journal sends a named route as the user in place or as a guest, and a signed call as an agent's start or a host,
 * each with only its own credential; the selection in place stays afterwards.
 */
#[TestsMachinery(TestJournal::class)]
final class JournalRoutesTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_owner_beats_and_a_guest_after_it_is_sent_to_sign_in(): void
    {
        $this->journal->owner();

        $this->journal->post('actors.presence.heartbeat')->assertNoContent();
        $this->journal->asGuest()->post('actors.presence.heartbeat')->assertRedirect('/login');
    }

    public function test_each_verb_sends_its_own_method(): void
    {
        $this->journal->owner()->recordCommands();
        $account = $this->journal->createAccount('Work');

        $this->journal->get('accounts.accounts')->assertOk();
        $this->journal->delete('accounts.remove', ['account' => $account->id])->assertRedirect();
        $this->journal->assertDispatched(RemoveAccountCommand::class, ['accountId' => $account->id]);
        $this->journal->put('accounts.rename', ['account' => $account->id])->assertMethodNotAllowed();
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
        $this->journal->owner()->idleAgent('Writer')->startSession('Writer', 'First');
        $this->journal->agentCall(
            'First',
            'POST',
            '/agent/heartbeat',
            ['request_key' => bin2hex(random_bytes(8))],
        )->assertSuccessful();

        $this->journal->startSession('Writer', 'Second');

        $this->journal->agentCall(
            'First',
            'POST',
            '/agent/heartbeat',
            ['request_key' => bin2hex(random_bytes(8))],
        )->assertUnauthorized();
        $this->journal->agentCall(
            'Second',
            'POST',
            '/agent/heartbeat',
            ['request_key' => bin2hex(random_bytes(8))],
        )->assertSuccessful();
    }
}
