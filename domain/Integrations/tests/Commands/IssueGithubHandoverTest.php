<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use Domain\Integrations\Commands\IssueGithubHandover\IssueGithubHandoverCommand;
use Domain\Integrations\Enums\GithubHandoverStatus;
use Domain\Integrations\Http\Resolvers\WaitingHandoverResolver;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

#[TestsCommand(IssueGithubHandoverCommand::class)]
final class IssueGithubHandoverTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_owners_handover_waits_on_the_digest_until_its_line_expires(): void
    {
        $handoverId = $this->journal->owner()->asOwner(new IssueGithubHandoverCommand('digest-1'))->get()->id;

        $handover = GithubHandover::query()->acrossActors()->whereKey($handoverId)->sole();
        $this->assertSame([GithubHandoverStatus::Waiting, 'digest-1'], [$handover->status, $handover->code_digest]);
        $this->assertTrue(WaitingHandoverResolver::on('digest-1')->resolve());

        $this->journal->travelTo($handover->expires_at->addMinute());
        $this->assertFalse(WaitingHandoverResolver::on('digest-1')->resolve());
    }
}
