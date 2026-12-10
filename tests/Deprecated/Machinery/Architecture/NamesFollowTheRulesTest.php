<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Architecture\Support\DeclaredName;
use Tests\Architecture\Support\NameGrammar;
use Tests\Architecture\Support\NameVocabulary;
use Tests\Architecture\Support\ProjectNames;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Every name of the project, in PHP, the frontend, the shell scripts and the file names, follows the
 * naming rules of NameGrammar and tools/refactoring/naming/forbidden-words.txt. Nothing is written
 * down as approved: the scan judges each name as it finds it, and reads again only the names of the files that changed.
 */
final class NamesFollowTheRulesTest extends TestCase
{
    private const string FIXTURE = 'tests/Deprecated/Fixtures/Architecture/Names';

    private const string FIX = 'Rename them all in one run with php tools/refactor rename --map=<word>:<new word>,..., then '
        .'again with --apply:';

    private const string FORBIDDEN_WORDS = 'tools/refactoring/naming/forbidden-words.txt';

    private const string VOCABULARY = 'storage/names/vocabulary.json';

    /**
     * The folders whose frontend files the frontend lister reads, from the project's root.
     */
    private const array FRONTEND_ROOTS = ['resources/js', 'domain'];

    /** @var list<DeclaredName> */
    private static array $projectNames;

    private static NameVocabulary $vocabulary;

    #[TimeLimit(seconds: 30, reason: 'A cold run reads every name of the project once; after it only changed files are read again.')]
    public function test_every_name_follows_the_naming_rules(): void
    {
        $names = self::projectNames();
        $faults = self::faultsOf($names);

        $this->assertSame([], $faults, self::FIX."\n".implode("\n", $faults));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function faults(): array
    {
        return [
            'an action verb with a better word' => ['class ReportStop (%s): its verb report'],
            'a command in the third person' => ['method ReportStop::closes() (%s): a command is imperative: close, not closes'],
            'an action class without its verb' => ['class LedgerRunner (%s): an action class starts with its verb'],
            'a thing named for what will be done with it' => ['class PartToSpawn (%s): named for what will be done with it (part to spawn)'],
            'a yes or no that is no question' => ['property PartToSpawn::$retired (%s): a yes or no answer reads as a question'],
            'a getter' => ['method PartToSpawn::getStep() (%s): named for its answer, never get first'],
            'a forbidden word' => ['method PartToSpawn::underway() (%s): holds the forbidden underway'],
            'a value named only by' => ['parameter $by (%s): is only the word by'],
            'an event that does not say what happened' => ['class PartStart (%s): an event says what happened'],
            'a state named with the gerund' => ['class ReadingLedgerState (%s): a state says what the agent is to do with the plain verb, not reading'],
            'an enum named State' => ['enum LedgerState (%s): an enum of where something stands is named Status: State names an agent state'],
            'a frontend purpose name' => ['variable ledgerToCheck (%s): named for what will be done with it (ledger to check)'],
            'a shell verb with a better word' => ['function report_stop (%s): its verb report'],
            'a shell function without its verb' => ['function ledger_of (%s): a shell function is verb_noun'],
        ];
    }

    #[DataProvider('faults')]
    #[TimeLimit(seconds: 30, reason: 'The first data set reads the names of the project, whose words the fixture is judged by.')]
    public function test_the_scan_finds_each_type_of_fault(string $fault): void
    {
        $fixtureNames = ProjectNames::projectNames([self::FIXTURE]);
        $faults = implode("\n", self::faultsOf($fixtureNames));
        $pattern = '/'.str_replace('%s', '[^)]*', preg_quote($fault, '/')).'/';

        $this->assertMatchesRegularExpression($pattern, $faults);
    }

    #[TimeLimit(seconds: 30, reason: 'It reads the names of the project to learn its words.')]
    public function test_the_learned_words_are_written_for_the_scans_of_some_of_the_code(): void
    {
        self::vocabulary()->writeTo(base_path(self::VOCABULARY));
        $words = json_decode((string) file_get_contents(base_path(self::VOCABULARY)), true, 4, JSON_THROW_ON_ERROR);

        $this->assertSame(['verbs', 'commandVerbs', 'nouns', 'sharedVerbs', 'happenings', 'typeNames'], array_keys($words));
        $this->assertContains('notify', $words['verbs']);
        $this->assertContains('NameVocabulary', $words['typeNames']);
    }

    /**
     * Every name of the project, read once in this process.
     *
     * @return list<DeclaredName>
     */
    private static function projectNames(): array
    {
        return self::$projectNames ??= ProjectNames::projectNames(ProjectNames::PROJECT_FOLDERS, self::FRONTEND_ROOTS);
    }

    /**
     * The faults of the names, judged by the words of the whole project.
     *
     * @param  list<DeclaredName>  $names
     * @return list<string>
     */
    public static function faultsOf(array $names): array
    {
        return NameGrammar::nameFaults($names, self::vocabulary(), base_path(self::FORBIDDEN_WORDS));
    }

    private static function vocabulary(): NameVocabulary
    {
        return self::$vocabulary ??= NameVocabulary::of(self::projectNames());
    }
}
