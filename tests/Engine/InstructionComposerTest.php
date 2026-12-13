<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Instructions\InstructionComposer;
use App\Engine\Testing\Attributes\EngineTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Skills\SkillsDomain;

#[EngineTest(InstructionComposer::class)]
final class InstructionComposerTest extends EngineTestCase
{
    public function test_the_journal_pieces_come_first_in_key_order_with_the_tools_filled_in(): void
    {
        $text = $this->textFor();

        $this->assertStringStartsWith(self::heading('access'), $text);
        $this->assertLessThan(strpos($text, self::heading('processes')), strpos($text, self::heading('journal')));
        $this->assertStringNotContainsString('{{', $text);
        $this->assertStringContainsString(implode(' ', ['-', JournalServer::toolNames()[0]]), $text);
    }

    public function test_a_domain_adds_its_piece_after_the_journal_and_takes_it_away_when_it_is_off(): void
    {
        $this->assertGreaterThan(strpos($this->textFor(), self::heading('shell')), strpos($this->textFor(), self::heading('skills')));

        $domains = array_values(array_diff(config('journal.domains'), [SkillsDomain::class]));

        config(['journal.domains' => $domains]);

        $this->app->forgetInstance(DomainRegistry::class);

        $this->assertStringNotContainsString(self::heading('skills'), $this->textFor());
    }

    /**
     * The instructions of a new actor.
     */
    private function textFor(): string
    {
        return $this->app->make(InstructionComposer::class)->textFor($this->actor());
    }

    /**
     * The line that names a piece in the composed text.
     */
    private static function heading(string $key): string
    {
        return implode(' ', ['===', $key, '===']);
    }
}
