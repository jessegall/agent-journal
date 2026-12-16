<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Language;

use App\Engine\Scripting\ScriptRegistry;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Data\CompiledScriptData;
use Domain\Scripts\Data\ScriptNameData;
use Domain\Scripts\Data\ScriptTestCaseData;
use Domain\Scripts\Data\ScriptVocabularyData;
use Domain\Scripts\Data\ScriptWordData;
use Domain\Scripts\Language\ScriptTester;
use Override;
use Tests\Engine\Fixtures\StartsWithout;
use Tests\Engine\Fixtures\WorkspaceWordsDomain;

#[Tests(ScriptVocabularyData::class)]
final class ScriptVocabularyDataTest extends EngineTestCase
{
    /**
     * The use case.
     */
    private const string USE_CASE = "USE Journal.WorkspaceWords.Events\nUSE Journal.WorkspaceWords.Scope\n\nGLOBAL SCOPE Workspace\n\nON IssueCreated AS event\n  IF event.title STARTS WITHOUT \"draft\"\n    SEND \"Thank you. {event.title} is looked at today.\"\n    NOTE \"Urgent, from a customer.\"\n  END\nEND\n";

    public function test_a_script_with_the_package_s_scope_trigger_keyword_and_comparison_runs(): void
    {
        $case = ScriptTestCaseData::from([
            'trigger' => 'Journal.WorkspaceWords.Events.IssueCreated',
            'situation' => 'an urgent issue',
            'expected' => 'output',
            'actorType' => 'Workspace',
            'values' => [
                'title' => 'Login fails',
            ],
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
        $this->assertContains(implode(' ', StartsWithout::words()), $words);
        $this->assertContains('Journal.WorkspaceWords.Events.IssueCreated', $triggers);
        $this->assertContains('Journal.WorkspaceWords.Scope.Workspace', $language->scopes);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [
            WorkspaceWordsDomain::class,
        ];
    }
}
