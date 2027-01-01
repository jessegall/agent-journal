<?php

declare(strict_types=1);

namespace Tests\Architecture\Engine;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Str;
use Tests\Architecture\Support\BindingDefinition;
use Tests\Architecture\Support\CommentProse;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Architecture\Support\PublicOwner;
use Tests\Architecture\Support\Violation;
use Tests\Architecture\Validators\Architecture\ConfigKeyScan;
use Tests\Architecture\Validators\Architecture\ContainerTagScan;
use Tests\Architecture\Validators\Architecture\GeneratedCodeValidator;
use Tests\Architecture\Validators\Architecture\HttpContainerAccessScan;
use Tests\Architecture\Validators\Architecture\RawNavigationScan;
use Tests\Architecture\Validators\Architecture\RawReflectionScan;
use Tests\Architecture\Validators\Architecture\RawSqlScan;
use Tests\Architecture\Validators\Architecture\StatusNamedStateScan;
use Tests\Architecture\Validators\CodeStyle\BindingRulesValidator;
use Tests\Architecture\Validators\CodeStyle\ComparedValueScan;
use Tests\Architecture\Validators\CodeStyle\ConstructorShapeScan;
use Tests\Architecture\Validators\CodeStyle\ForwardingConstantScan;
use Tests\Architecture\Validators\CodeStyle\SingleKeySpreadValidator;
use Tests\Architecture\Validators\CodeStyle\TrailingNullScan;
use Tests\Architecture\Validators\CodeStyle\UntypedConstantScan;
use Tests\Architecture\Validators\Data\DataClassScan;
use Tests\Architecture\Validators\Data\JsonDecodeScan;
use Tests\Architecture\Validators\Data\ManualDataMappingValidator;
use Tests\Architecture\Validators\Facts\CallScan;
use Tests\Architecture\Validators\Frontend\FrontendImportValidator;
use Tests\Architecture\Validators\Models\AccessorReadValidator;
use Tests\Architecture\Validators\Models\ArrayCastValidator;
use Tests\Architecture\Validators\Models\ColumnJsonValidator;
use Tests\Architecture\Validators\Models\ModelAccessorValidator;
use Tests\Architecture\Validators\Models\ModelClauseValidator;
use Tests\Architecture\Validators\Models\ModelSectionValidator;
use Tests\Architecture\Validators\Models\ModelThrowValidator;
use Tests\Architecture\Validators\Models\OutsideQueryValidator;
use Tests\Architecture\Validators\Models\RelationQueryScan;
use Tests\Architecture\Validators\Pages\ChildPageScan;
use Tests\Architecture\Validators\Pages\HttpRequestScan;
use Tests\Architecture\Validators\Pages\InertiaHeaderScan;
use Tests\Architecture\Validators\Pages\PageClassRoleScan;
use Tests\Architecture\Validators\Pages\PageComponentFileScan;
use Tests\Architecture\Validators\Tests\LiteralSentenceAssertionScan;
use Tests\Architecture\Validators\Tests\TestClassMethodScan;
use Tests\Architecture\Validators\Wording\CommentValidator;
use Tests\Architecture\Validators\Wording\NameGrammarValidator;
use Tests\Architecture\Validators\Wording\PromptTextValidator;
use Tests\Architecture\Validators\Wording\RepositoryNameScan;
use Tests\Architecture\Validators\Wording\ScriptCommentValidator;
use Tests\Architecture\Validators\Wording\SingleImplementationValidator;
use Tests\Architecture\Validators\Wording\UserWordValidator;
use Tests\Support\ScanCache\DomainFileReader;
use Tools\Refactoring\PHP\Support\CodeGenerator;
use Tools\Refactoring\PHP\Support\Exceptions\RefactorToolUnknown;
use Tools\Refactoring\PHP\Support\RefactorToolRegistry;

/**
 * What each rule finds in an extension, judged as the journal's own test of the rule judges the journal.
 */
final class ExtensionVerdicts
{
    /**
     * The folders of a domain a rule's journal test judges, where they are not the rule's own paths; '' is the whole
     * domain.
     *
     * @var array<class-string<CodeValidator<mixed>>, list<string>>
     */
    private const array FOLDERS = [
        AccessorReadValidator::class => [''],
        ArrayCastValidator::class => ['src/Models'],
        CallScan::class => ['tests'],
        ChildPageScan::class => ['src', 'routes'],
        ColumnJsonValidator::class => [''],
        ConstructorShapeScan::class => ['src/Models'],
        ForwardingConstantScan::class => [''],
        HttpContainerAccessScan::class => ['src/Http'],
        InertiaHeaderScan::class => ['tests'],
        LiteralSentenceAssertionScan::class => ['tests'],
        ManualDataMappingValidator::class => [''],
        ModelAccessorValidator::class => ['src/Models'],
        ModelClauseValidator::class => ['src/Models'],
        ModelSectionValidator::class => [''],
        ModelThrowValidator::class => ['src/Models'],
        OutsideQueryValidator::class => [''],
        RawNavigationScan::class => ['resources/js'],
        RawReflectionScan::class => ['src', 'tests'],
        SingleImplementationValidator::class => [''],
        SingleKeySpreadValidator::class => [''],
        StatusNamedStateScan::class => ['src', 'tests'],
        TestClassMethodScan::class => ['tests'],
        UntypedConstantScan::class => [''],
    ];

    /**
     * The rules whose verdict compares the extension's facts with the journal's.
     *
     * @var list<class-string<CodeValidator<mixed>>>
     */
    private const array COMPARING = [
        ContainerTagScan::class,
        OutsideQueryValidator::class,
        RelationQueryScan::class,
        SingleImplementationValidator::class,
        SingleKeySpreadValidator::class,
    ];

    /**
     * Whether the rule's journal test judges other folders of a domain than the rule's paths.
     *
     * @param  class-string<CodeValidator<mixed>>  $rule
     * @return bool
     */
    public static function judgesFolders(string $rule): bool
    {
        return isset(self::FOLDERS[$rule]);
    }

    /**
     * Whether the rule's verdict needs the journal's facts beside the extension's.
     *
     * @param  class-string<CodeValidator<mixed>>  $rule
     * @return bool
     */
    public static function compares(string $rule): bool
    {
        return in_array($rule, self::COMPARING, true);
    }

    /**
     * The extension's files in the folders the rule's journal test judges.
     *
     * @param  CodeValidator<mixed>  $rule
     * @param  list<string>  $files
     * @return list<string>
     */
    public static function filesJudged(CodeValidator $rule, array $files): array
    {
        $folders = self::FOLDERS[$rule::class];
        $names = $rule->fileNames();

        return array_values(array_filter(
            $files,
            static fn (string $file): bool => self::liesInFolder($file, $folders) && self::isNamedLike($file, $names),
        ));
    }

    /**
     * What the rule finds in the facts of an extension.
     *
     * @param  CodeValidator<mixed>  $rule
     * @param  array<string, list<mixed>>  $facts
     * @param  string  $folder
     * @param  string  $namespace
     * @param  array<string, non-empty-string>  $ownedWords
     * @param  list<string>  $nameWords  the words in the names of the package's domains, models and tables
     * @return list<mixed>
     */
    public static function of(
        CodeValidator $rule,
        array $facts,
        string $folder,
        string $namespace,
        array $ownedWords,
        array $nameWords,
    ): array {
        return match ($rule::class) {
            BindingRulesValidator::class => self::bindingFaults($rule->validate($facts), $namespace),
            FrontendImportValidator::class => self::frontendFaults($facts, $folder, $namespace),
            GeneratedCodeValidator::class => self::generatedCodeFaults($rule, $facts),
            ModelSectionValidator::class => ModelSectionValidator::faultsOf($facts),
            NameGrammarValidator::class => self::nameFaults($rule, $facts, $folder, $ownedWords, $nameWords),
            UserWordValidator::class => $rule->faultsWithOwnedWords($facts, array_keys($ownedWords)),
            CommentValidator::class, ScriptCommentValidator::class => CommentProse::faultsBesides(
                self::reported($rule, $facts),
                $nameWords,
            ),
            OutsideQueryValidator::class => OutsideQueryValidator::faultsOf($facts),
            SingleKeySpreadValidator::class => SingleKeySpreadValidator::faultsOf($facts),
            AccessorReadValidator::class => AccessorReadValidator::faultsOf($facts),
            SingleImplementationValidator::class => self::implementationFaults($facts),
            PageClassRoleScan::class => self::reported($rule, array_filter(
                $facts,
                str_contains(?, '/Http/Pages/'),
                ARRAY_FILTER_USE_KEY,
            )),
            PageComponentFileScan::class => self::missingComponents($facts),
            // A package keeps its prompts in the one language file it is named after.
            PromptTextValidator::class => self::reported($rule, array_filter(
                $facts,
                static fn (string $path): bool => ! str_contains($path, '/lang/'),
                ARRAY_FILTER_USE_KEY,
            )),
            RawSqlScan::class => self::rawQueries($facts),
            CallScan::class => CallScan::bareEventFakesIn($facts),
            ComparedValueScan::class => ComparedValueScan::validationsIn($facts, app(AccountProviderRegistry::class)->all()),
            ConfigKeyScan::class => ConfigKeyScan::unknownIn($facts, app(Repository::class)),
            ContainerTagScan::class => ContainerTagScan::faultsBetween(array_filter(
                $facts,
                static fn (string $path): bool => str_starts_with($path, base_path('app').'/'),
                ARRAY_FILTER_USE_KEY,
            ), array_filter(
                $facts,
                static fn (string $path): bool => ! str_starts_with($path, base_path('app').'/'),
                ARRAY_FILTER_USE_KEY,
            )),
            DataClassScan::class => DataClassScan::faultsOf($facts),
            HttpRequestScan::class => self::requestFaults($facts),
            JsonDecodeScan::class => JsonDecodeScan::looseIn($facts),
            RawNavigationScan::class => self::reported($rule, array_filter(
                $facts,
                static fn (string $path): bool => ! str_ends_with($path, '.php'),
                ARRAY_FILTER_USE_KEY,
            )),
            RelationQueryScan::class => array_keys(RelationQueryScan::relationQueriesIn($facts)),
            RepositoryNameScan::class => RepositoryNameScan::faultsOf($facts),
            StatusNamedStateScan::class => StatusNamedStateScan::namedIn(array_merge([], ...array_values($facts))),
            TestClassMethodScan::class => TestClassMethodScan::collisionsAmong($facts),
            TrailingNullScan::class => TrailingNullScan::faultsOf($facts),
            default => self::reported($rule, $facts),
        };
    }

    /**
     * The findings of the rule's own verdict; a rule that reports its facts as they are gives each with its file.
     *
     * @param  CodeValidator<mixed>  $rule
     * @param  array<string, list<mixed>>  $facts
     * @return list<mixed>
     */
    private static function reported(CodeValidator $rule, array $facts): array
    {
        if ($rule->validate($facts) !== array_merge([], ...array_values($facts))) {
            return CodeValidatorRegistry::judged($rule, $facts);
        }

        $findings = [];

        foreach ($facts as $path => $entries) {
            $file = CodeValidatorRegistry::relativePathOf($path);

            foreach ($entries as $entry) {
                $findings[] = self::locatedAt($file, $entry);
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * One fact as a line that names its file.
     */
    private static function locatedAt(string $file, mixed $fact): string
    {
        if (is_int($fact)) {
            return "{$file}:{$fact}";
        }

        if (is_string($fact)) {
            if (str_contains($fact, $file)) {
                return $fact;
            }

            if (ctype_digit((string) strtok($fact, "\t :"))) {
                return "{$file}:{$fact}";
            }

            return "{$file} {$fact}";
        }

        $line = is_array($fact) && isset($fact['line']) ? ":{$fact['line']}" : '';
        $rest = is_array($fact) ? array_diff_key($fact, ['line' => true]) : $fact;

        return "{$file}{$line}\t".implode(' ', array_filter((array) $rest, is_scalar(...)));
    }

    /**
     * @param  string  $file
     * @param  list<string>  $folders
     * @return bool
     */
    private static function liesInFolder(string $file, array $folders): bool
    {
        $root = DomainFileReader::extensionFolderOf($file);

        $relative = substr($file, strlen("{$root}/"));
        $inDomain = preg_replace('~^domain/[^/]+/~', '', $relative) ?? $relative;

        return str_starts_with($file, "{$root}/") && array_any(
            $folders,
            static fn (string $folder): bool => $folder === ''
                || str_starts_with($relative, "{$folder}/") || str_starts_with($inDomain, "{$folder}/"),
        );
    }

    /**
     * @param  string  $file
     * @param  list<string>  $patterns
     * @return bool
     */
    private static function isNamedLike(string $file, array $patterns): bool
    {
        return array_any($patterns, static fn (string $pattern): bool => fnmatch($pattern, basename($file)));
    }

    /**
     * Names that break the journal's rules, with the package's own words allowed only in its folder.
     *
     * @param  NameGrammarValidator  $rule
     * @param  array<string, list<mixed>>  $facts
     * @param  string  $folder
     * @param  array<string, non-empty-string>  $ownedWords
     * @param  list<string>  $nameWords
     * @return list<string>
     */
    private static function nameFaults(
        NameGrammarValidator $rule,
        array $facts,
        string $folder,
        array $ownedWords,
        array $nameWords,
    ): array {
        $relative = ProjectNameReader::projectPath($folder, base_path()).'/';
        $words = array_map(strtolower(...), array_keys($ownedWords));

        $declared = array_fill_keys($words, [$relative]);

        return $rule->faultsWithOwnedWords($facts, $declared, array_fill_keys($nameWords, [$relative]));
    }

    /**
     * The binding violations for the package's registered ownership.
     *
     * @param  list<array{namespace: string, definitions: list<BindingDefinition>}>  $facts
     * @param  string  $namespace
     * @return list<string>
     */
    private static function bindingFaults(array $facts, string $namespace): array
    {
        $owners = [PublicOwner::core(), new PublicOwner(self::nameIn($namespace), $namespace)];

        return array_map(
            static fn (Violation $violation): string => "{$violation->file}:{$violation->line} {$violation->subject}",
            BindingRulesValidator::faultsOf($facts, $owners),
        );
    }

    /**
     * The imports that cross a border, with the package's own Vue folder as one more owner.
     *
     * @param  array<string, list<mixed>>  $facts
     * @param  string  $folder
     * @param  string  $namespace
     * @return list<mixed>
     */
    private static function frontendFaults(array $facts, string $folder, string $namespace): array
    {
        $root = base_path().'/';
        $owners = [];

        foreach (DomainFileReader::domainFolders('resources/js') as $source) {
            $owners[Str::kebab(basename(dirname($source, 2)))] = substr($source, strlen($root));
        }

        $path = str_starts_with($folder, $root) ? substr($folder, strlen($root)) : $folder;

        $owners[Str::kebab(self::nameIn($namespace))] = $path.'/resources/js';

        $rule = new FrontendImportValidator(base_path(), $owners);
        $findings = FrontendImportValidator::ofType($rule->validate($facts), FrontendImportValidator::BOUNDARY);

        return array_column($findings, 'text');
    }

    /**
     * The short domain name in the extension's declared namespace.
     */
    private static function nameIn(string $namespace): string
    {
        return basename(str_replace('\\', '/', trim($namespace, '\\')));
    }

    /**
     * Generated-file findings, with generator keys known to the registered tools even on a cold cache.
     *
     * @param  CodeValidator<mixed>  $rule
     * @param  array<string, list<mixed>>  $facts
     * @return list<mixed>
     */
    private static function generatedCodeFaults(CodeValidator $rule, array $facts): array
    {
        $tools = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            if ($fact['type'] !== 'marked') {
                continue;
            }

            try {
                $tool = RefactorToolRegistry::classOf($fact['key']);
            } catch (RefactorToolUnknown) {
                continue;
            }

            if (is_subclass_of($tool, CodeGenerator::class)) {
                $tools[$fact['key']] = [
                    'type' => 'generator',
                    'key' => $tool::key(),
                    'line' => 1,
                    'path' => $tool,
                ];
            }
        }

        return CodeValidatorRegistry::judged($rule, $facts + ['registered generators' => array_values($tools)]);
    }

    /**
     * Missing component paths named by pages of the extension.
     *
     * @param  array<string, list<array{component: string, line: int}>>  $facts
     * @return list<string>
     */
    private static function missingComponents(array $facts): array
    {
        $missing = [];

        foreach ($facts as $path => $components) {
            foreach ($components as $component) {
                if (! is_file($component['component'])) {
                    $missing[] = "{$path}:{$component['line']} names a missing Vue file at {$component['component']}";
                }
            }
        }

        return $missing;
    }

    /**
     * The requests that share a method or sit in an open one, and the responses held under another name.
     *
     * @param  array<string, list<array{line: int, class: string, method: string, isPrivate: bool, requestCount: int, variable: string|null}>>  $facts
     * @return list<string>
     */
    private static function requestFaults(array $facts): array
    {
        $faults = [];

        foreach ($facts as $path => $requests) {
            $file = CodeValidatorRegistry::relativePathOf($path);

            foreach ($requests as $request) {
                if (HttpRequestScan::isMisplaced($request)) {
                    $faults[] = "{$file}:{$request['line']} {$request['class']}::{$request['method']}";
                }

                if (HttpRequestScan::isMisnamed($request)) {
                    $faults[] = "{$file}:{$request['line']} \${$request['variable']}";
                }
            }
        }

        return $faults;
    }

    /**
     * Handwritten queries outside the model folders and migrations.
     *
     * @param  array<string, list<int>>  $facts
     * @return list<string>
     */
    private static function rawQueries(array $facts): array
    {
        $findings = [];

        foreach ($facts as $path => $lines) {
            if (str_contains($path, '/Models/') || str_contains($path, '/migrations/')) {
                continue;
            }

            array_push($findings, ...array_map(static fn (int $line): string => "{$path}:{$line}", $lines));
        }

        return $findings;
    }

    /**
     * Naming findings for sole implementations of contracts.
     *
     * @param  array<string, list<array{type: string, name: string, implements: list<string>, isAbstract: bool, line: int}>>  $facts
     * @return list<string>
     */
    private static function implementationFaults(array $facts): array
    {
        $declarations = [];

        foreach ($facts as $path => $entries) {
            foreach ($entries as $entry) {
                $declarations[] = [
                    ...$entry,
                    'file' => $path,
                ];
            }
        }

        return SingleImplementationValidator::faultsOf($declarations);
    }
}
