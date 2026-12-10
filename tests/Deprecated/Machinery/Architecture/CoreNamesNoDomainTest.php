<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Illuminate\Support\Str;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\CommandIdScan;
use Tests\Architecture\Support\CoreDomainText;
use Tests\Architecture\Support\IdentifierScan;
use Tests\Architecture\TestCase;
use Tests\Architecture\Validators\Domains\CoreNamesDomainValidator;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * Core never names a domain, read as text, in its code, config, routes, migrations, frontend or test support, and its
 * own names never hold a domain model name of two words or more; only the composition files may name a domain.
 */
final class CoreNamesNoDomainTest extends TestCase
{
    private const string HOW_TO_FIX = 'Core reaches a domain only through what it exports: ';

    private const string FIXTURE = 'tests/Deprecated/Fixtures/CoreDomainText';

    private const string MODEL_NAME_FIXTURE = 'tests/Deprecated/Fixtures/CoreDomainModelNames';

    private const string MODEL_NAME_ADVICE = 'Core never names a domain model: move the code that needs it into the domain, '
        .'or reach it through a contract core declares.';

    /**
     * The folders of core's own PHP code.
     */
    private const array CORE_FOLDERS = ['app', 'routes', 'config', 'database', 'tests/Support'];

    #[TimeLimit(seconds: 10, reason: 'It scans PHP and frontend references across the whole application.')]
    public function test_core_names_no_domain(): void
    {
        $output = $this->validateOutput(base_path());

        $this->assertNoResults(trim($output), self::HOW_TO_FIX.$output);
    }

    public function test_a_domain_name_is_reported_in_core_and_its_relation_api_and_skipped_in_composition_and_generated_caches(): void
    {
        preg_match_all('/^(\S+):(\d+)\t/m', $this->validateOutput(base_path(self::FIXTURE)), $found, PREG_SET_ORDER);

        $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);
        $this->assertSame(
            [
                'app/Records/Models/Concerns/Api/RecordThingsApi.php:7',
                'app/Support/ConversationItem.php:7',
                'app/Support/ConversationItem.php:8',
                'app/Support/ConversationItem.php:10',
                'app/Support/ConversationItem.php:12',
                'app/Support/DomainReference.php:8',
                'config/external.php:6',
                'resources/js/pages/DomainRecord.ts:2',
                'tests/Deprecated/Support/DomainFixtureCall.php:6',
            ],
            $actual,
        );
    }

    #[TimeLimit(seconds: 30, reason: 'It parses every PHP file of core and the domains.')]
    public function test_core_writes_no_domain_model_name(): void
    {
        $folders = array_map(base_path(...), self::CORE_FOLDERS);

        $this->assertNoResults(self::modelNamesIn($folders), self::MODEL_NAME_ADVICE);
    }

    public function test_a_domain_model_name_in_a_core_name_is_found(): void
    {
        $found = self::modelNamesIn([base_path(self::MODEL_NAME_FIXTURE)]);
        $names = array_map(static fn (string $fault) => Str::before(Str::after($fault, ': '), ' '), $found);

        $this->assertSame(['currentScriptEditorBinding', 'currentScriptEditorBinding', 'MessagePinReader'], $names);
    }

    /**
     * Each name in the folders that holds the short name of a domain model, as "path:line: name names Model".
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function modelNamesIn(array $folders): array
    {
        $models = self::domainModelWords();
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(IdentifierScan::class, $folders) as $path => $names) {
            foreach (array_filter($names, self::isChosenName(...)) as $named) {
                foreach ($models as $model => $words) {
                    if (self::holdsWords(self::wordsOf($named['name']), $words)) {
                        $relative = Str::after($path, base_path().'/');
                        $faults[] = "{$relative}:{$named['line']}: {$named['name']} names {$model}";
                    }
                }
            }
        }

        return $faults;
    }

    /**
     * The words of each domain model's short name of two words or more, by that name.
     *
     * @return array<string, list<string>>
     */
    private static function domainModelWords(): array
    {
        $models = [];

        foreach (ArchitectureTester::findingsInFolders(CommandIdScan::class, DomainFileReader::domainCode()) as $facts) {
            foreach ($facts as $fact) {
                $short = class_basename($fact['class']);
                $words = self::wordsOf($short);

                if ($fact['fact'] === 'model' && count($words) > 1) {
                    $models[$short] = $words;
                }
            }
        }

        return $models;
    }

    /**
     * Whether a name is one core's code chose, in camel or Pascal case; a snake case name is a stored column.
     *
     * @param  array{line: int, name: string}  $named
     */
    private static function isChosenName(array $named): bool
    {
        return ! str_contains($named['name'], '_');
    }

    /**
     * The lower-case words of a name written in camel or Pascal case.
     *
     * @return list<string>
     */
    private static function wordsOf(string $name): array
    {
        return array_map(strtolower(...), explode('_', Str::snake($name)));
    }

    /**
     * Whether the words hold the other words in a row.
     *
     * @param  list<string>  $words
     * @param  list<string>  $wanted
     */
    private static function holdsWords(array $words, array $wanted): bool
    {
        $length = count($wanted);

        foreach (array_keys($words) as $start) {
            if (array_slice($words, $start, $length) === $wanted) {
                return true;
            }
        }

        return false;
    }

    private function validateOutput(string $root): string
    {
        $files = CoreDomainText::coreFiles($root);
        $findings = ArchitectureTester::findingsByFile(CoreNamesDomainValidator::class, $files);
        $faults = self::faultLines(self::byRelativePath($findings));
        $rootFolder = substr($root, strlen(base_path()) + 1);

        return $rootFolder === '' ? $faults : str_replace("{$rootFolder}/", '', $faults);
    }

    /**
     * @param  array<string, list<mixed>>  $findings
     * @return array<string, list<mixed>>
     */
    private static function byRelativePath(array $findings): array
    {
        $paths = array_map(static fn (string $path) => substr($path, strlen(base_path()) + 1), array_keys($findings));

        return array_combine($paths, array_values($findings));
    }
}
