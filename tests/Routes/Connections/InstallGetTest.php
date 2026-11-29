<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\RevokeProjectInvitation\RevokeProjectInvitationCommand;
use Tests\Support\Connections\ConnectsProjects;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Entries\RouteEntryTestCase;
use Tests\Support\Seeding\TestJournal;

/**
 * A machine fetches the install script of a line the owner issued: nothing is sent on.
 */
#[TestsRoute('GET', 'connections.install')]
final class InstallGetTest extends RouteEntryTestCase
{
    use ConnectsProjects;

    private const string INSTALLATION_SECRET = 'installation-secret-0123456789abcdef';

    private const string UNUSABLE_LINE = 'journal: this install line cannot be used. '
        ."Copy a new one from the journal.\n";

    public function test_the_script_holds_its_invitation_code_and_downloads_again_without_spending_the_line(): void
    {
        $invitation = $this->issueLine('the-code');

        foreach ([1, 2] as $download) {
            $this->assertStringContainsString(
                'the-code',
                (string) $this->journal->route('GET', 'connections.install', ['invitationCode' => 'the-code'])->assertOk()->getContent(),
                "download {$download}",
            );
        }

        $this->assertNull($invitation->refresh()->spent_at);
    }

    public function test_a_revoked_line_answers_the_generic_failure(): void
    {
        $invitation = $this->issueLine('the-code');
        $this->journal->asOwner(new RevokeProjectInvitationCommand($invitation->id));

        $this->assertSame(
            self::UNUSABLE_LINE,
            $this->journal->route('GET', 'connections.install', ['invitationCode' => 'the-code'])->assertNotFound()->getContent(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $this->issueLine('the-code');

        return RouteCall::as(Caller::Public)->parameters([
            'invitationCode' => 'the-code',
        ]);
    }
}
