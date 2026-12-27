<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\States;

use App\Engine\States\StartLine;
use App\Engine\States\WalkResult;
use Domain\Core\Agents\Overview\OverviewLineWriter;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An agent finds nothing in its context at the start of a session but the line that sends it to its overview.
 */
#[TestSubject(StartLine::class)]
final class StartLineTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_only_codex_reads_how_to_get_the_overview_whole(): void
    {
        $this->actor();

        $lines = $this->app->make(OverviewLineWriter::class);

        $this->assertStringContainsString('max_output_tokens', $lines->lineFor($this->agentActor()->actorId()));
        $this->assertStringContainsString('max_output_tokens', $lines->refusalFor($this->agentActor()->actorId()));
        $this->assertStringNotContainsString('max_output_tokens', $lines->lineFor($this->terminalAgent()->actorId()));
    }

    public function test_any_other_line_at_a_start_is_left_out(): void
    {
        $result = new WalkResult();

        $result->addContext('A long list of a domain.');
        $result->addStartLine('Read your overview.');

        $this->assertSame(['A long list of a domain.'], $result->keepStartLine());
        $this->assertSame('Read your overview.', $result->response()->context->get());
    }
}
