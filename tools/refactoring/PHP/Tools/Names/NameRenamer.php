<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Names;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Parsing\MatchRemover;
use Illuminate\Container\Container;
use Override;
use Symfony\Component\Process\Process;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\DeclaredName;
use Tests\Architecture\Support\NameWordSplitter;
use Tests\Architecture\Support\ProjectNameReader;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tools\Refactoring\PHP\Steps\MoveClassesStep;
use Tools\Refactoring\PHP\Steps\RenameMembersStep;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Committer;
use Tools\Refactoring\PHP\Support\FrontendNameText;
use Tools\Refactoring\PHP\Support\PhraseReplacement;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * The one rename tool: renames every name holding a word of the map in PHP, TypeScript and Vue, in one run; give every
 * rename of a piece of work in one map. A dry run prints the diffs; shell names are renamed by hand.
 *
 *   php tools/refactor rename --map=answered:carried,answerMessage:recordMessage [--type=class,method]
 *       [--namespace=App\\Sessions] [--path=app] [--list=<file>] [--verb] [--apply]
 *
 * A line of the --list file holds the pairs of one file or folder: app/Sessions/Run.php answered:carried,kind:type.
 * --verb renames only actions that start with the word; --type, --namespace and --path limit the names chosen.
 */
final class NameRenamer extends RefactorTool implements ArgumentReceiver
{
    private const array TYPE_TYPES = ['class', 'interface', 'trait', 'enum'];

    /**
     * @var array{types: array<string, string>, members: list<list<string>>, frontend: list<string>}|null
     */
    private array|null $plan = null;

    private string $activeRoot = '';

    // ----------[ Steps ]----------

    /**
     * @param  list<PhraseReplacement>  $pairs
     * @param  list<string>  $types  the declaration types to rename, all when empty
     * @param  list<string>  $paths  the folders whose names are read
     * @param  bool  $isVerb
     * @param  string  $root
     * @param  Option<string>  $namespace  the namespace whose names are renamed; none for every namespace
     */
    public function __construct(
        private readonly array $pairs,
        private readonly array $types,
        private readonly array $paths,
        private readonly bool $isVerb,
        private readonly string $root,
        private readonly Option $namespace = new None(),
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $pairs = [];
        $types = [];
        $namespace = new None();
        $paths = [];
        $isVerb = false;
        $root = dirname(__DIR__, 5);

        foreach ($arguments as $argument) {
            match (true) {
                str_starts_with($argument, '--map=') => array_push($pairs, ...self::pairsOf(substr($argument, 6))),
                str_starts_with($argument, '--type=') => $types = explode(',', substr($argument, 7)),
                str_starts_with($argument, '--namespace=') => $namespace = self::namespaceOf(substr($argument, 12)),
                str_starts_with($argument, '--path=') => $paths[] = substr($argument, 7),
                str_starts_with($argument, '--root=') => $root = rtrim(substr($argument, 7), '/'),
                $argument === '--verb' => $isVerb = true,
                str_contains($argument, ' ') => array_push($pairs, ...self::pairsOfLine($argument)),
                default => null,
            };
        }

        return new self(
            $pairs,
            $types,
            $paths ?: ProjectNameReader::PROJECT_FOLDERS,
            $isVerb,
            $root,
            $namespace,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->renameMembers(...),
            $this->renameFrontend(...),
            $this->renameClasses(...),
            UnusedImportDropper::class,
            $this->releaseCode(...),
        ];
    }

    /**
     * Releases the files held for this rename.
     */
    private function releaseCode(CodebaseTree $tree): void
    {
        ScanCache::forget();
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function renameMembers(CodebaseTree $tree): void
    {
        $this->activeRoot = $tree->isPackage() ? $tree->root() : $this->root;

        if (! $tree->isPackage()) {
            $folders = glob($this->root.'/packages/*', GLOB_ONLYDIR) ?: [];

            if ($folders !== []) {
                $git = new Process([...ProjectNameReader::projectGit(), 'check-ignore', '--', ...$folders]);

                $git->run();

                if ($git->getExitCode() > 1) {
                    throw new \RuntimeException($git->getErrorOutput());
                }

                foreach (array_filter(explode("\n", $git->getOutput())) as $path) {
                    echo "Package left out because Git ignores it: {$path}\n";
                }
            }
        }

        $plan = $this->plan($tree);

        foreach ($plan['frontend'] as $line) {
            echo "frontend {$line}\n";
        }

        foreach ($plan['types'] as $old => $new) {
            echo "{$old} ".ClassNameText::shortName($new)."\n";
        }

        foreach ($plan['members'] as $rename) {
            echo implode(' ', $rename)."\n";
        }

        if ($plan['members'] !== []) {
            new RenameMembersStep($plan['members'], [], $this->root)($tree);
        }
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function renameFrontend(CodebaseTree $tree): void
    {
        $root = $tree->isPackage() ? $tree->root() : $this->root;
        $texts = new FrontendNameText($tree, $root)->editedTexts($this->plan($tree)['frontend']);

        foreach ($texts as $path => $text) {
            $tree->textFile($path)->rewriteText($text);
        }
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function renameClasses(CodebaseTree $tree): void
    {
        $moves = $this->plan($tree)['types'];

        if ($moves !== []) {
            $root = $tree->isPackage() ? $tree->root() : $this->root;

            new MoveClassesStep($moves, $root)($tree);
        }
    }

    /**
     * What the map renames, worked out once from the names the project declares: the class moves, the member renames
     * and the frontend renames.
     *
     * @param  CodebaseTree  $tree
     * @return array{types: array<string, string>, members: list<list<string>>, frontend: list<string>}
     */
    private function plan(CodebaseTree $tree): array
    {
        if ($this->plan !== null) {
            return $this->plan;
        }

        $types = [];
        $members = [];
        $frontend = [];

        $packageRoot = $tree->isPackage() ? $tree->root() : '';

        $paths = $tree->isPackage() ? ['.'] : $this->paths;

        foreach (ProjectNameReader::projectNames($paths, packageRoot: $packageRoot, keepsCode: true) as $declared) {
            if (! $this->isChosen($declared)) {
                continue;
            }

            if (preg_match('/\.(ts|vue):\d+$/', $declared->location) === 1) {
                $frontend[] = $this->frontendLine($declared);
            } elseif (preg_match('/\.php:\d+$/', $declared->location) === 1) {
                $this->planPhpName($declared, $types, $members);
            }
        }

        return $this->plan = [
            'types' => $types,
            'members' => array_values(array_unique($members, SORT_REGULAR)),
            'frontend' => array_values(array_unique($frontend)),
        ];
    }

    /**
     * @param  DeclaredName  $declared
     * @param  array<string, string>  $types
     * @param  list<list<string>>  $members
     */
    private function planPhpName(DeclaredName $declared, array &$types, array &$members): void
    {
        $shortName = ltrim(MatchRemover::remove('/^.*::|\(\)$/', $declared->name), '$');
        $file = $this->fileOf($declared);
        $renamed = $this->replacedWord($shortName, $file);
        $isType = in_array($declared->declarationType, self::TYPE_TYPES, true);
        $movedTo = ClassNameText::namespaceOf($declared->owner).'\\'.$renamed;

        match (true) {
            $isType && Option::fromValue($declared->owner)->isDefined() => $types[$declared->owner] = $movedTo,
            $isType => null,
            in_array($declared->declarationType, ['parameter', 'variable'], true) => $members[] = [
                'variable',
                $file,
                $shortName,
                $renamed,
            ],
            $declared->declarationType === 'case' => $members[] = ['constant', $declared->owner, $shortName, $renamed],
            default => $members[] = [$declared->declarationType, $declared->owner, $shortName, $renamed],
        };
    }

    /**
     * The frontend renamer's line for one name: "<file>:<line> old new", the name without the component it is in.
     */
    private function frontendLine(DeclaredName $declared): string
    {
        $shortName = MatchRemover::remove('/^.*::/', $declared->name);

        return "{$declared->location} {$shortName} ".$this->replacedWord($shortName, $this->fileOf($declared));
    }

    /**
     * The file that declares the name, from the root of the project.
     */
    private function fileOf(DeclaredName $declared): string
    {
        $location = MatchRemover::remove('/:\d+$/', $declared->location);
        $root = $this->activeRoot ?: $this->root;

        if (str_starts_with($location, $root.'/')) {
            return substr($location, strlen($root) + 1);
        }

        return $location;
    }

    /**
     * Whether a name holds a word of the map, or with --verb is an action (a method or function that returns nothing,
     * or an action class) that starts with it, where an action keeps its action word.
     */
    private function isChosen(DeclaredName $declared): bool
    {
        $words = NameWordSplitter::of($declared->name);
        $isAction = $declared->role === 'action';
        $holdsWord = false;

        foreach ($this->pairsFor($this->fileOf($declared)) as $pair) {
            $holdsWord = $holdsWord || ($this->isVerb
                ? $isAction && Option::fromArraysValue($words, 0)->select($pair->phrase)->isDefined()
                : self::holdsPhrase($words, explode(' ', $pair->phrase)));
        }

        return $holdsWord && $this->isType($declared) && $this->isInNamespace($declared);
    }

    /**
     * The namespace an argument names, without its leading separator; none for an empty one.
     *
     * @param  string  $argument
     * @return Option<string>
     */
    private static function namespaceOf(string $argument): Option
    {
        return Option::fromValue(ltrim($argument, '\\'));
    }

    /**
     * Whether the name is declared in the chosen namespace; every name is without one.
     */
    private function isInNamespace(DeclaredName $declared): bool
    {
        foreach ($this->namespace as $namespace) {
            return str_starts_with($declared->owner, "{$namespace}\\");
        }

        return true;
    }

    /**
     * Whether it is type.
     */
    private function isType(DeclaredName $declared): bool
    {
        return $this->types === [] || in_array($declared->declarationType, $this->types, true);
    }

    /**
     * The identifier the file declares with every pair of the map that applies there, in order.
     */
    private function replacedWord(string $identifier, string $file): string
    {
        foreach ($this->pairsFor($file) as $pair) {
            $identifier = self::replacedPhrase($identifier, $pair->phrase, $pair->replacement, $this->isVerb);
        }

        return $identifier;
    }

    /**
     * The pairs that rename the names of the file.
     *
     * @param  string  $file
     * @return list<PhraseReplacement>
     */
    private function pairsFor(string $file): array
    {
        return array_values(
            array_filter($this->pairs, static fn (PhraseReplacement $pair): bool => $pair->appliesTo($file)),
        );
    }

    /**
     * The pairs of a line of the list, all limited to the path the line starts with.
     *
     * @param  string  $line
     * @return list<PhraseReplacement>
     */
    private static function pairsOfLine(string $line): array
    {
        [$path, $map] = explode(' ', $line, 2);

        return self::pairsOf($map, new Some($path));
    }

    /**
     * The map's pairs as phrases of lowercase words: answerMessage:recordMessage and "answer message:record message"
     * are the same pair.
     *
     * @param  string  $map
     * @param  Option<string>  $path  the file or folder the pairs are limited to
     * @return list<PhraseReplacement>
     */
    private static function pairsOf(string $map, Option $path = new None()): array
    {
        $pairs = [];

        foreach (explode(',', $map) as $pair) {
            $phrases = explode(':', $pair);
            $old = Option::fromValue($phrases[0]);
            $new = Option::fromArraysValue($phrases, 1);

            if ($old->isDefined() && $new->isDefined()) {
                $pairs[] = new PhraseReplacement(self::phraseOf($old->get()), self::phraseOf($new->get()), $path);
            }
        }

        return $pairs;
    }

    /**
     * A name or a phrase as its lowercase words parted by single spaces.
     */
    private static function phraseOf(string $text): string
    {
        $words = array_merge(...array_map(NameWordSplitter::of(...), explode(' ', trim($text))));

        return implode(' ', array_map(strtolower(...), $words));
    }

    /**
     * The identifier with each whole run of the phrase replaced, or with an action word only its first, in the spelling of the
     * words it replaces (report, Report or REPORT).
     */
    private static function replacedPhrase(string $identifier, string $word, string $replacement, bool $isVerb): string
    {
        preg_match_all('/[A-Z]+(?![a-z])|[A-Z]?[a-z0-9]+|[^A-Za-z0-9]+/', $identifier, $segments);

        $segments = $segments[0];
        $phrase = explode(' ', $word);
        $replacementWords = explode(' ', $replacement);
        $replaced = [];

        for ($at = 0; $at < count($segments); $at++) {
            $run = self::phraseRunAt($segments, $at, $phrase);

            if ($run === [] || ($isVerb && $at !== 0)) {
                $replaced[] = $segments[$at];

                continue;
            }

            $replaced[] = self::spelledLike($segments, $run, $replacementWords);

            $at = end($run);
        }

        return implode($replaced);
    }

    /**
     * Whether the words of a name hold the phrase's words one after another.
     *
     * @param  list<string>  $words
     * @param  list<string>  $phrase
     * @return bool
     */
    private static function holdsPhrase(array $words, array $phrase): bool
    {
        for ($at = 0; $at + count($phrase) <= count($words); $at++) {
            if (array_slice($words, $at, count($phrase)) === $phrase) {
                return true;
            }
        }

        return false;
    }

    /**
     * The places of the segments that spell the phrase from a segment on, word segments with at most one separator
     * between two of them, or none when the phrase does not start there.
     *
     * @param  list<string>  $segments
     * @param  int  $at
     * @param  list<string>  $phrase
     * @return list<int>
     */
    private static function phraseRunAt(array $segments, int $at, array $phrase): array
    {
        $run = [];

        foreach ($phrase as $index => $word) {
            if ($index > 0 && self::isSeparatorAt($segments, $at)) {
                $at++;
            }

            $matched = Option::fromArraysValue($segments, $at)->map(strtolower(...))->select($word);

            if ($matched->isEmpty()) {
                return [];
            }

            $run[] = $at;

            $at++;
        }

        return $run;
    }

    /**
     * Whether the segment at the place is one character that separates words, such as an underscore.
     *
     * @param  list<string>  $segments
     * @param  int  $at
     * @return bool
     */
    private static function isSeparatorAt(array $segments, int $at): bool
    {
        foreach (Option::fromArraysValue($segments, $at) as $segment) {
            return preg_match('/^[^A-Za-z0-9]$/', $segment) === 1;
        }

        return false;
    }

    /**
     * The separator between the first two matched segments; none when they stand side by side.
     *
     * @param  list<string>  $segments
     * @param  list<int>  $run
     * @return Option<string>
     */
    private static function separatorOf(array $segments, array $run): Option
    {
        if (count($run) > 1 && $run[1] - $run[0] === 2) {
            return new Some($segments[$run[0] + 1]);
        }

        return new None();
    }

    /**
     * The replacement's words written the way the matched segments were: REPORT_NAME, ReportName, reportName or
     * report_name.
     *
     * @param  list<string>  $segments
     * @param  list<int>  $run
     * @param  list<string>  $replacement
     * @return string
     */
    private static function spelledLike(array $segments, array $run, array $replacement): string
    {
        $first = $segments[$run[0]];
        $separator = self::separatorOf($segments, $run);
        $isUpper = $first === strtoupper($first) && ctype_alpha($first) && strlen($first) > 1;
        $words = [];

        foreach ($replacement as $index => $word) {
            $words[] = match (true) {
                $isUpper => strtoupper($word),
                $separator->isEmpty() && ($index > 0 || ctype_upper($first[0])) => ucfirst($word),
                $index === 0 && ctype_upper($first[0]) => ucfirst($word),
                default => $word,
            };
        }

        $isSplit = $separator->isEmpty() && count($run) === 1 && count($replacement) > 1;

        if ($isSplit && ($isUpper || str_contains(implode($segments), '_'))) {
            $separator = new Some('_');
        }

        foreach ($separator as $glue) {
            return implode($glue, $words);
        }

        return implode($words);
    }

    // ----------[ Tests ]----------

    /**
     * The one rename tool: one dry run over the fixture of names lists every PHP and frontend name the pairs of its map
     * change, and writes nothing.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            private const string FIXTURE = 'tests/Fixtures/Architecture/Names';

            private const string RECEIVER_FIXTURES = 'tests/Fixtures/RefactorTools/RenameNames';

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    $this->takenNamespaceCase(),
                    $this->receiverCase('TypedProperty', 'a call through a typed property is renamed'),
                    $this->receiverCase(
                        'NarrowedVariable',
                        'a call on a variable an instanceof test narrows is renamed only for its class',
                    ),
                    $this->receiverCase('TypedParameter', 'a call on a typed parameter is renamed'),
                    $this->receiverCase('LocalFromNew', 'a call on a local made with new is renamed'),
                    $this->receiverCase('LocalFromCall', 'a call on a local given by a typed return is renamed'),
                    $this->receiverCase('UniqueUnknown', 'an unknown receiver is left, also when only one class has it'),
                    $this->receiverCase('SharedUnknown', 'an unknown receiver is left when classes share it'),
                    $this->receiverCase('OutsideClass', 'a call on a class outside the project is left'),
                    $this->receiverCase(
                        'ClassStringValue',
                        'a static call through a class name held in a property is renamed',
                    ),
                    $this->enumCase(),
                    $this->localVariableCase(),
                    $this->namedArgumentCase(),
                ];
            }

            /**
             * A case renaming a constructor parameter and a method parameter that calls pass by name: in an attribute, a
             * new and a call on a typed receiver the name follows, and a call on a receiver the code does not tie keeps it.
             */
            private function namedArgumentCase(): ToolFixtureCase
            {
                $path = self::RECEIVER_FIXTURES.'/NamedArguments';
                $tool = NameRenamer::fromArguments(['--map=shade:tint', '--path='.$path]);

                return new ToolFixtureCase('a parameter\'s named arguments follow it in an attribute, a new and a call tied by type', $tool, [
                    "{$path}/Caller.php",
                    "{$path}/Target/Glow.php",
                    "{$path}/Target/Painter.php",
                ]);
            }

            /**
             * A case renaming an enum and the members that spell its word in one run, so the file that imports the enum
             * has its tree and its names changed together.
             */
            private function enumCase(): ToolFixtureCase
            {
                $path = self::RECEIVER_FIXTURES.'/EnumAndMembers';
                $tool = NameRenamer::fromArguments(['--map=kind:sort', '--path='.$path]);

                return new ToolFixtureCase('an enum and the members spelling its word are renamed in one run', $tool, [
                    "{$path}/Caller.php",
                    "{$path}/Target/Kind.php",
                ]);
            }

            /**
             * A case renaming a local variable of a file under tests, whose names the scan reads from the project root.
             */
            private function localVariableCase(): ToolFixtureCase
            {
                $path = self::RECEIVER_FIXTURES.'/LocalVariable';
                $tool = NameRenamer::fromArguments(['--map=frontier:unvisited', '--path='.$path]);

                return new ToolFixtureCase('a local variable of a file under tests is renamed', $tool, [
                    "{$path}/Explorer.php",
                ]);
            }

            /**
             * A case renaming an interface to the name of its class, in a file that imports both and another namespace
             * whose last word is that of the interface's.
             */
            private function takenNamespaceCase(): ToolFixtureCase
            {
                $namespace = 'Tests\\Fixtures\\RefactorTools\\RenameNames\\TakenNamespace\\Target\\Contracts';
                $path = self::RECEIVER_FIXTURES.'/TakenNamespace';
                $tool = NameRenamer::fromArguments(['--map=reader:cache', '--namespace='.$namespace, '--path='.$path]);

                return new ToolFixtureCase('a class whose new name is taken is written through a namespace the file leaves free', $tool, [
                    "{$path}/Caller.php",
                    "{$path}/Target/SegmentCache.php",
                    "{$path}/Target/Contracts/SegmentReader.php",
                ]);
            }

            /**
             * A case renaming one method of the case's Target namespace to listen, over the files of its folder.
             */
            private function receiverCase(string $folder, string $name): ToolFixtureCase
            {
                $namespace = 'Tests\\Fixtures\\RefactorTools\\RenameNames\\'.$folder.'\\Target';
                $path = self::RECEIVER_FIXTURES.'/'.$folder;
                $others = in_array($folder, ['UniqueUnknown', 'OutsideClass'], true) ? [] : ["{$path}/Other/Radio.php"];
                $tool = NameRenamer::fromArguments(['--map=hear:listen', '--namespace='.$namespace, '--path='.$path]);

                return new ToolFixtureCase($name, $tool, ["{$path}/Caller.php", "{$path}/Target/Walk.php", ...$others]);
            }

            public function test_one_rename_run_lists_every_pair_of_its_map_for_php_and_frontend_names(): void
            {
                $renames = $this->renamePairsIn($this->listingOfRun('--map=ledger:account,runner:worker'));

                $this->assertContains(['LedgerRunner', 'AccountWorker'], $renames);
                $this->assertContains(['ledgerToCheck', 'accountToCheck'], $renames);
            }

            /**
             * @param  string  $map
             * @return string
             */
            private function listingOfRun(string $map): string
            {
                $paths = DomainFileReader::in([base_path(self::FIXTURE)]);
                $tool = NameRenamer::fromArguments([$map, '--path='.self::FIXTURE]);

                ob_start();

                try {
                    $tool->run(new CodebaseTree($paths), new Committer(false), new Container());
                } finally {
                    $listing = (string) ob_get_clean();
                }

                return $listing;
            }

            /**
             * Each line of a rename listing that names an old and a new name, as the pair of them.
             *
             * @param  string  $listing
             * @return list<list<string>>
             */
            private function renamePairsIn(string $listing): array
            {
                $lines = array_filter(array_map(trim(...), explode("\n", $listing)));

                return array_values(array_map($this->renamePairOf(...), $lines));
            }

            /**
             * The old name, without its namespace, and the new name a listing line ends with.
             *
             * @param  string  $line
             * @return list<string>
             */
            private function renamePairOf(string $line): array
            {
                $words = explode(' ', $line);
                $oldName = array_slice(explode('\\', $words[count($words) - 2]), -1)[0];

                return [$oldName, end($words)];
            }
        };
    }
}
