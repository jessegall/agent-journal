<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use Domain\Plugins\Enums\PluginPanelType;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckPanels;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(CheckPanels::class)]
final class CheckPanelsTest extends EngineTestCase
{
    public function test_known_rules_and_reasons_read_in_the_journals_words_and_anything_else_stays_plain_text(): void
    {
        $run = new PluginCheckRun();
        $run->findings = [
            ['rule' => 'line-width', 'path' => 'src/Task.php', 'line' => 12],
            ['rule' => '<img src=x onerror=alert(1)>', 'path' => 'src/<b>.php', 'line' => 3],
            ['rule' => 'domain.title', 'path' => 'src/Other.php', 'line' => 1],
        ];
        $run->coverage = [
            'skipped' => [['file' => 'src/Task.php', 'rule' => 'bounded-reads', 'reason' => 'parser_unavailable']],
            'reason' => 'checker-missing',
        ];

        [$findings, $coverage] = $this->app->make(CheckPanels::class)->of($run);

        $this->assertSame(PluginPanelType::Findings, $findings->type);
        $this->assertSame(__('plugins.rules.line-width'), $findings->rows[0]->label);
        $this->assertSame('src/Task.php:12', $findings->rows[0]->detail);
        $this->assertSame('<img src=x onerror=alert(1)>', $findings->rows[1]->label);
        $this->assertSame('src/<b>.php:3', $findings->rows[1]->detail);
        $this->assertSame('domain.title', $findings->rows[2]->label);
        $this->assertSame(PluginPanelType::Coverage, $coverage->type);
        $this->assertSame(__('plugins.rules.bounded-reads'), $coverage->rows[0]->label);
        $this->assertStringContainsString(__('plugins.reasons.parser_unavailable'), $coverage->rows[0]->detail);
        $this->assertSame(__('plugins.reasons.checker-missing'), $coverage->rows[1]->label);
    }

    public function test_a_run_without_findings_or_gaps_gives_empty_panels_with_their_words(): void
    {
        [$findings, $coverage] = $this->app->make(CheckPanels::class)->of(new PluginCheckRun());

        $this->assertSame([], $findings->rows);
        $this->assertSame([], $coverage->rows);
        $this->assertSame(__('plugins.panels.findings.empty'), $findings->emptyText);
    }
}
