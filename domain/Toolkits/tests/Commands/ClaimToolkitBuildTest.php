<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\ClaimToolkitBuild\ClaimToolkitBuildCommand;
use Domain\Toolkits\Tests\Support\ToolkitAttemptTestCase;
use Tests\Support\Attributes\CommandTest;

#[CommandTest(ClaimToolkitBuildCommand::class)]
final class ClaimToolkitBuildTest extends ToolkitAttemptTestCase
{
    public function test_a_second_claim_of_the_same_queued_version_starts_no_second_attempt(): void
    {
        $this->claim($this->build, 'secret-1');
        $this->claimAt($this->build, 1, 'secret-2');

        $this->assertSame(1, $this->build->refresh()->countAttempts());
    }
}
