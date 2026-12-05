<?php

declare(strict_types=1);

namespace Tests\Architecture;

use DeclaredName;
use NameVocabulary;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Architecture\Support\ToolFileScan;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every name of the project, in PHP, the frontend, the shell scripts and the file names, follows the
 * naming rules of tools/refactoring/name-grammar.php and tools/refactoring/naming/forbidden-words.txt. Nothing is written
 * down as approved: the scan judges each name as it finds it, and reads again only the names of the files that changed.
 */
final class NamesFollowTheRulesTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/Architecture/Names';

    private const string FORBIDDEN_WORDS = 'tools/refactoring/naming/forbidden-words.txt';

    private const string VOCABULARY = 'storage/names/vocabulary.json';

    private const string TOOL = 'project-names.php';

    /**
     * The folders whose frontend files the frontend lister reads, from the project's root.
     */
    private const array FRONTEND_ROOTS = ['resources/js', 'domain'];

    private const array FRONTEND_LISTER = ['tools/refactoring/list-frontend-names.ts', 'tools/refactoring/frontendNames.ts'];

    /**
     * @var list<DeclaredName>|null
     */
    private static array|null $projectNames = null;

    #[TimeLimit(seconds: 30, reason: 'A cold run reads every name of the project once; after it only changed files are read again.')]
    public function test_every_name_follows_the_naming_rules(): void
    {
        $names = self::projectNames();
        $faults = self::faultsOf($names);

        $this->assertSame([], $faults, implode("\n", $faults));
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
        $fixtureNames = self::namesIn([self::FIXTURE], [self::FIXTURE]);
        $faults = implode("\n", self::faultsOf($fixtureNames));
        $pattern = '/'.str_replace('%s', '[^)]*', preg_quote($fault, '/')).'/';

        $this->assertMatchesRegularExpression($pattern, $faults);
    }

    #[TimeLimit(seconds: 30, reason: 'It reads the names of the project to learn its words.')]
    public function test_the_learned_words_are_written_for_the_scans_of_some_of_the_code(): void
    {
        NameVocabulary::of(self::projectNames())->writeTo(base_path(self::VOCABULARY));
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
        ToolFileScan::load(self::TOOL);

        return self::$projectNames ??= self::namesIn(PROJECT_FOLDERS, self::FRONTEND_ROOTS);
    }

    /**
     * The faults of the names, judged by the words of the whole project.
     *
     * @param  list<DeclaredName>  $names
     * @return list<string>
     */
    private static function faultsOf(array $names): array
    {
        $vocabulary = NameVocabulary::of(self::projectNames());

        return nameFaults($names, $vocabulary, base_path(self::FORBIDDEN_WORDS));
    }

    /**
     * Every name the project's files under the folders declare: each file's own read through ScanCache, the frontend
     * files' all in one run of the frontend lister when any of them changed.
     *
     * @param  list<string>  $folders
     * @param  list<string>  $frontendRoots
     * @return list<DeclaredName>
     */
    private static function namesIn(array $folders, array $frontendRoots): array
    {
        ToolFileScan::load(self::TOOL);
        $files = projectFiles($folders);
        $context = ['root' => base_path()];
        /** @var array<string, array{names: list<DeclaredName>, traitUserParents: array<string, list<string>>}> $phpFacts */
        $phpFacts = self::toolFindings(self::TOOL, 'phpNameFactsIn', self::filesEndingIn($files, ['php']), $context);
        $frontendContext = [...$context, 'roots' => $frontendRoots, 'lister' => self::frontendListerVersion()];
        $frontendNames = self::textFindings('frontendNamesIn', self::filesEndingIn($files, ['ts', 'vue']), $frontendContext);
        $shellNames = self::textFindings('shellNamesIn', self::filesOutside($files, ['php', 'ts', 'vue']), $context);

        return [
            ...namesWithTraitOverrides(array_values($phpFacts)),
            ...array_merge(...array_values($frontendNames)),
            ...array_merge(...array_values($shellNames)),
            ...fileNames($files),
        ];
    }

    /**
     * The version of the frontend lister, which the names tool runs and does not load, so a changed lister reads every
     * frontend file again.
     */
    private static function frontendListerVersion(): string
    {
        $lister = array_map(base_path(...), self::FRONTEND_LISTER);

        return implode(',', array_map(sha1_file(...), $lister));
    }

    /**
     * What a judge of the names tool finds in each file's text, read through ScanCache.
     *
     * @param  callable-string  $judge
     * @param  list<string>  $files
     * @param  array<string, mixed>  $context
     * @return array<string, list<mixed>>
     */
    private static function textFindings(string $judge, array $files, array $context): array
    {
        $scan = ToolFileScan::text(self::TOOL, $judge, $context);

        return self::scannedFindings($scan, $files);
    }

    /**
     * @param  list<string>  $files
     * @param  list<string>  $extensions
     * @return list<string>
     */
    private static function filesEndingIn(array $files, array $extensions): array
    {
        return array_values(array_filter($files, fn (string $file) => in_array(pathinfo($file, PATHINFO_EXTENSION), $extensions, true)));
    }

    /**
     * @param  list<string>  $files
     * @param  list<string>  $extensions
     * @return list<string>
     */
    private static function filesOutside(array $files, array $extensions): array
    {
        return array_values(array_diff($files, self::filesEndingIn($files, $extensions)));
    }
}
