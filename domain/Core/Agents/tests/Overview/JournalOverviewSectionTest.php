<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Overview;

use App\Engine\Bus\CommandBus;
use App\Engine\Publishing\Contracts\PublishedTextReader;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Enums\OverviewPart;
use Domain\Core\Agents\Mcp\Tools\ReadOverviewTool;
use Domain\Core\Agents\Overview\JournalOverviewSection;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\SkillsDomain;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalOverviewSection::class)]
final class JournalOverviewSectionTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_without_a_domain_that_teaches_the_journal_one_line_says_where_its_text_is_read_whole(): void
    {
        $this->actor();

        $agent = $this->terminalAgent();

        $this->switchOffSkills();

        $lines = $this->app->make(JournalOverviewSection::class)->linesFor($agent);
        $text = $this->app->make(PublishedTextReader::class)->textOf($agent->actorId())->get();

        $this->assertCount(1, $lines);
        $this->assertStringContainsString(ReadOverviewTool::NAME, $lines[0]);
        $this->assertLessThan(200, strlen($lines[0]));
        $this->assertGreaterThan(200, strlen($text));

        $this->asActor($agent, static function () use ($text): void {
            $firstLine = Str::before($text, "\n");

            JournalServer::tool(ReadOverviewTool::class)->assertDontSee($firstLine);

            JournalServer::tool(ReadOverviewTool::class, ['part' => OverviewPart::Journal->value])
                ->assertHasNoErrors()
                ->assertSee($text);
        });
    }

    /**
     * Runs the journal from here on without skills.
     */
    private function switchOffSkills(): void
    {
        $domains = array_diff(config('journal.domains'), [SkillsDomain::class]);

        config(['journal.domains' => array_values($domains)]);

        $this->restartDomains();

        $this->app->forgetInstance(CommandBus::class);
    }
}
