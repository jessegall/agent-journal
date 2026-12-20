<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use Domain\Scripts\Attributes\Condition;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Data\ScriptNameData;
use Domain\Scripts\Data\ScriptTestCaseData;
use Domain\Scripts\Data\ScriptVocabularyData;
use Domain\Scripts\Data\ScriptWordData;
use Domain\Scripts\Language\ScriptRegistry;
use Domain\Scripts\Language\ScriptTester;
use Domain\Scripts\Tests\Fixtures\StartsWithout;
use Domain\Scripts\Tests\Fixtures\WorkspaceWordsDomain;
use Override;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ScriptVocabularyData::class)]
final class ScriptVocabularyDataTest extends EngineTestCase
{
    /**
     * The use case.
     */
    private const string USE_CASE = "USE Journal.WorkspaceWords.Events\nUSE Journal.Actors.Scope\n\nGLOBAL SCOPE Workspace\n\nON IssueCreated AS event\n  IF event.title STARTS WITHOUT \"draft\"\n    SEND \"Thank you. {event.title} is looked at today.\"\n    NOTE \"Urgent, from a customer.\"\n  END\nEND\n";

    public function test_a_script_with_the_package_s_scope_trigger_keyword_and_comparison_runs(): void
    {
        $case = ScriptTestCaseData::from([
            'trigger' => 'Journal.WorkspaceWords.Events.IssueCreated',
            'situation' => 'an urgent issue',
            'expected' => 'output',
            'actorType' => 'Workspace',
            'values' => ['title' => 'Login fails'],
        ]);

        $results = $this->domain(ScriptTester::class)->resultsOf(CompiledScriptData::ofSource(self::USE_CASE), [$case]);

        $this->assertCount(2, $results[0]->outputs);
        $this->assertStringContainsString('Login', $results[0]->outputs[0]);
    }

    public function test_the_editor_lists_what_the_package_brings(): void
    {
        $language = ScriptVocabularyData::ofLanguage($this->domain(ScriptRegistry::class));

        $words = array_map(static fn (ScriptWordData $word): string => $word->words, [
            ...$language->keywords,
            ...$language->comparisons,
        ]);

        $triggers = array_map(static fn (ScriptNameData $trigger): string => $trigger->name, $language->triggers);

        $this->assertContains('NOTE', $words);
        $this->assertContains(Condition::of(StartsWithout::class)->phrase, $words);
        $this->assertContains('Journal.WorkspaceWords.Events.IssueCreated', $triggers);
        $this->assertContains('Journal.Actors.Scope.Workspace', $language->scopes);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [WorkspaceWordsDomain::class];
    }
}
