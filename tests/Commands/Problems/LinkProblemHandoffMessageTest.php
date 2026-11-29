<?php

declare(strict_types=1);

namespace Tests\Commands\Problems;

use App\Hosts\Commands\NotifyHostInventory\NotifyHostInventoryCommand;
use App\Hosts\Protocol\Payloads\HostInventoryPayload;
use App\Models\Problems\Problem;
use App\Problems\Commands\LinkProblemHandoffMessage\LinkProblemHandoffMessageCommand;
use App\Problems\Commands\ReconcileProblem\ReconcileProblemCommand;
use App\Problems\Enums\ProblemType;
use App\Problems\ProblemScanContext;
use App\Problems\Values\InstallationProblemSnapshot;
use App\Problems\Values\ProblemSubject;
use Carbon\CarbonImmutable;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A handed-off problem keeps the message its handoff sent, so the recipient's read of it shows.
 */
#[TestsCommand(LinkProblemHandoffMessageCommand::class)]
final class LinkProblemHandoffMessageTest extends TestCase
{
    use RefreshHookDatabase;

    private const string MESSAGE = '01JMESSAGE0000000000000001';

    private const string RELEASE = '6.2.0';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->publishRelease(self::RELEASE)->enrollHost('Mac', [base_path()]);
        $this->journal->asSystem(new NotifyHostInventoryCommand(
            $this->journal->hostCalled('Mac')->hostId,
            HostInventoryPayload::from(['protocol' => 1, 'release' => '6.1.4', 'capabilities' => [], 'processes' => []]),
        ));
    }

    /**
     * The host's outdated release, found by a scan, queued for the journal's own repair.
     */
    private function queuedProblem(): Problem
    {
        $subject = new ProblemSubject(ProblemType::HostRelease, $this->journal->hostCalled('Mac')->hostId);
        $scan = ProblemScanContext::at(CarbonImmutable::now(), self::RELEASE, InstallationProblemSnapshot::unavailable());
        $this->journal->asSystem(new ReconcileProblemCommand($subject, $scan));

        return Problem::query()->activeFor($subject)->firstOrFail();
    }

    public function test_the_problem_keeps_its_handoff_message(): void
    {
        $problem = $this->queuedProblem();

        $this->journal->asOwner(new LinkProblemHandoffMessageCommand($problem->id, self::MESSAGE));

        $this->assertSame(self::MESSAGE, Problem::query()->findOrFail($problem->id)->message_id);
    }
}
