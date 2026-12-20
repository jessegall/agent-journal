<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Frontend;

use App\Engine\Options\Option;
use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\AlikeMarkupFinder;
use Tests\Architecture\Support\MarkupGroup;
use Tests\Architecture\Support\MarkupPiece;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Exceptions\MarkupLeft;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\SourceEdit;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Support\Vue\ComponentDraft;
use Tools\Refactoring\PHP\Support\Vue\ComponentDrafter;
use Tools\Refactoring\PHP\Support\Vue\ComponentNamer;
use Tools\Refactoring\PHP\Support\Vue\ComponentValue;
use Tools\Refactoring\PHP\Support\Vue\ExtractedComponent;
use Tools\Refactoring\PHP\Support\Vue\MarkupOccurrence;
use Tools\Refactoring\PHP\Support\Vue\VueFile;
use Tools\Refactoring\PHP\Support\Vue\VueFileRewriter;

/**
 * Writes one component for markup that stands in several places and uses it there, and prints each group it leaves with the
 * reason. Folders or Vue files after the tool's name limit it to those; a line `<file>:<line> <Name>` in the --list file names
 * the component for the group that stands there.
 */
final class ComponentExtractor extends RefactorTool implements ArgumentReceiver
{
    /**
     * The frontend folders.
     */
    private const array FRONTEND_FOLDERS = ['resources/js', 'domain'];

    /**
     * The parts of a path of code a generator writes.
     */
    private const array GENERATED = ['/generated/', '/actions/', '/routes/'];

    /**
     * The most a good component is given, and the most slots and class props it has.
     */
    private const int VALUE_LIMIT = 6;

    /**
     * The slot limit.
     */
    private const int SLOT_LIMIT = 3;

    /**
     * The classes limit.
     */
    private const int CLASSES_LIMIT = 1;

    /**
     * The elements a component draws at least, or else the classes it puts on its one element.
     */
    private const int ELEMENT_MINIMUM = 2;

    /**
     * The single class minimum.
     */
    private const int SINGLE_CLASS_MINIMUM = 5;

    // ----------[ Steps ]----------

    /**
     * @param  array<string, string>  $names  the name of a component by a place of its markup, as <file>:<line>
     * @param  list<string>  $folders  the folders and files it is limited to, from the project's folder; all when empty
     */
    public function __construct(
        private readonly array $names = [],
        private readonly array $folders = [],
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $names = [];
        $folders = [];

        foreach ($arguments as $argument) {
            $words = explode(' ', str_replace("\t", ' ', trim($argument)));
            $isName = count($words) > 1 && str_contains($words[0], ':');

            if ($isName) {
                $names[$words[0]] = $words[count($words) - 1];
            } elseif (Option::fromValue($words[0])->isDefined() && ! str_starts_with($words[0], '#')) {
                $folders[] = rtrim($words[0], '/');
            }
        }

        return new self($names, $folders);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->extractComponents(...)];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function extractComponents(CodebaseTree $tree): void
    {
        $files = $this->filesOf($tree);
        $first = array_first($files);
        $located = $first === null ? [] : VueFile::located($first->path);

        if ($located === []) {
            return;
        }

        [$project] = $located;
        $taken = array_map(static fn (TreeFile $file): string => basename($file->path, '.vue'), array_values($files));
        $limited = array_filter($files, $this->isWanted(...), ARRAY_FILTER_USE_KEY);

        $markup = array_map(
            static fn (string $path, TreeFile $file): array => AlikeMarkupFinder::markupOf($path, $file->committedCode()),
            array_keys($limited),
            array_values($limited),
        );

        $components = [];

        foreach (AlikeMarkupFinder::groupsOf($markup) as $group) {
            $locations = implode(' + ', array_map(static fn (MarkupPiece $piece): string => $piece->location(), $group->pieces));

            try {
                $component = $this->componentOf($group, $files, $tree, $project, $taken, $components);

                $components[] = $component;

                $taken[] = $component->name;

                echo "{$component->path} ({$component->summary()}): {$locations}\n";
            } catch (MarkupLeft $left) {
                echo "left, {$left->getMessage()}: {$locations}\n";
            }
        }

        $this->write($components, $files, $tree, $project);
    }

    /**
     * Every Vue file of the tree, by its path from the project's folder: those it was made of, or else the whole frontend.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, TreeFile>
     */
    private function filesOf(CodebaseTree $tree): array
    {
        $named = [];

        foreach ($tree->files('<template') as $file) {
            $named[] = $file;
        }

        $vue = array_filter($named, static fn (TreeFile $file): bool => str_ends_with($file->path, '.vue'));

        foreach ($vue === [] ? self::FRONTEND_FOLDERS : [] as $folder) {
            $textFilesUnder = $tree->textFilesUnder("{$tree->root()}/{$folder}", ['*.vue']);

            array_push($vue, ...$textFilesUnder);
        }

        $files = [];

        foreach ($vue as $file) {
            $path = VueFile::located($file->path)[1] ?? null;
            $isGenerated = array_any(self::GENERATED, str_contains($file->path, ?));

            if ($path !== null && ! $isGenerated) {
                $files[$path] = $file;
            }
        }

        ksort($files);

        return $files;
    }

    /**
     * Whether the run covers the file.
     */
    private function isWanted(string $path): bool
    {
        return $this->folders === [] || array_any(
            $this->folders,
            static fn (string $folder): bool => $path === $folder || str_starts_with($path, "{$folder}/"),
        );
    }

    /**
     * The component for a group of shared markup.
     *
     * @param  MarkupGroup  $group
     * @param  array<string, TreeFile>  $files
     * @param  CodebaseTree  $tree
     * @param  string  $project
     * @param  list<string>  $taken
     * @param  list<ExtractedComponent>  $components  the components of the larger groups
     * @return ExtractedComponent
     *
     * @throws MarkupLeft
     */
    private function componentOf(
        MarkupGroup $group,
        array $files,
        CodebaseTree $tree,
        string $project,
        array $taken,
        array $components,
    ): ExtractedComponent {
        $occurrences = [];

        foreach ($group->pieces as $piece) {
            $file = new VueFile($piece->path, $files[$piece->path]->committedCode());
            $element = $file->elementAt($piece->start()) ?? throw MarkupLeft::because("{$piece->location()} cannot be read");

            $occurrences[] = new MarkupOccurrence($file, $element);
        }

        self::assertNoComponentYet($occurrences);
        self::assertApart($occurrences, $components);

        $codeOf = static fn (string $path): Option => $tree->textFile($project.$path)->writtenCode();
        $draft = new ComponentDrafter($occurrences, $codeOf)->draft();

        self::assertWorthwhile($draft);

        $namer = new ComponentNamer($occurrences, $draft);

        $given = array_find_key($this->names, static fn (string $name, string $location): bool => array_any(
            $occurrences,
            static fn (MarkupOccurrence $occurrence): bool => $occurrence->location() === $location,
        ));

        $name = $given === null ? $namer->name($taken) : $this->names[$given];
        $path = self::folderFor($occurrences, $namer->folder())."/{$name}.vue";

        $written = $tree->textFile($project.$path)->writtenCode();

        if ($written->flatMap(Option::fromValue(...))->isDefined()) {
            throw MarkupLeft::because("{$path} is there already: give it another name with --list");
        }

        return ExtractedComponent::of($path, $occurrences, $draft);
    }

    /**
     * Refuses markup that one of the files draws alone, where the others may use that file: it is the component already.
     *
     * @param  non-empty-list<MarkupOccurrence>  $occurrences
     *
     * @throws MarkupLeft
     */
    private static function assertNoComponentYet(array $occurrences): void
    {
        $owners = array_unique(array_map(static fn (MarkupOccurrence $occurrence): string => $occurrence->file->owner(), $occurrences));

        $isShared = static fn (VueFile $file): bool => str_contains($file->path, '/components/')
            && (count($owners) === 1 || $file->owner() === 'resources/js');

        $isWhole = static fn (MarkupOccurrence $occurrence): bool => $isShared($occurrence->file)
            && $occurrence->file->isDrawnBy($occurrence->element);

        $paths = array_values(array_map(
            static fn (MarkupOccurrence $occurrence): string => $occurrence->file->path,
            array_filter($occurrences, $isWhole),
        ));

        if (count($paths) === count($occurrences)) {
            throw MarkupLeft::because('each of them is a component already, so make them one by hand');
        }

        if ($paths !== []) {
            throw MarkupLeft::because("{$paths[0]} draws it already, so use that component in the other places");
        }
    }

    /**
     * Refuses markup inside a piece this run already replaces.
     *
     * @param  non-empty-list<MarkupOccurrence>  $occurrences
     * @param  list<ExtractedComponent>  $components
     *
     * @throws MarkupLeft
     */
    private static function assertApart(array $occurrences, array $components): void
    {
        foreach ($components as $component) {
            foreach ($component->occurrences as $replaced) {
                $isInside = static fn (MarkupOccurrence $occurrence): bool => $occurrence->file->path === $replaced->file->path
                    && $occurrence->element->start < $replaced->element->end
                    && $replaced->element->start < $occurrence->element->end;

                if (array_any($occurrences, $isInside)) {
                    throw MarkupLeft::because("a place of it lies in {$component->name}, so run the tool again after this run");
                }
            }
        }
    }

    /**
     * Refuses a component that would be worse than the copies.
     *
     * @param  ComponentDraft  $draft
     *
     * @throws MarkupLeft
     */
    private static function assertWorthwhile(ComponentDraft $draft): void
    {
        $values = count($draft->values);
        $classes = count($draft->valuesOf(ComponentValue::CLASSES));
        $isOneElement = $draft->elementCount < self::ELEMENT_MINIMUM;

        throw_if($values > self::VALUE_LIMIT, MarkupLeft::because("the component would be given {$values} values"));
        throw_if(count($draft->slots) > self::SLOT_LIMIT, MarkupLeft::because('the component would be mostly slots'));

        $condition = $classes > self::CLASSES_LIMIT;
        $exception = MarkupLeft::because("{$classes} of its inner elements look different, so choose one look first");

        throw_if(
            $condition,
            $exception,
        );

        throw_if(
            $isOneElement && $draft->classCount < self::SINGLE_CLASS_MINIMUM,
            MarkupLeft::because("only one element with {$draft->classCount} classes is shared, around other content"),
        );
    }

    /**
     * The folder the component belongs in: the partials of the one page that uses it, the components of the one domain that does,
     * or the shared components.
     *
     * @param  non-empty-list<MarkupOccurrence>  $occurrences
     * @param  string  $type
     * @return string
     */
    private static function folderFor(array $occurrences, string $type): string
    {
        $pages = array_map(static fn (MarkupOccurrence $occurrence): string|null => $occurrence->file->pageFolder(), $occurrences);
        $owners = array_map(static fn (MarkupOccurrence $occurrence): string => $occurrence->file->owner(), $occurrences);

        if ($pages[0] !== null && count(array_unique($pages)) === 1) {
            return "{$pages[0]}/partials";
        }

        $owner = count(array_unique($owners)) === 1 ? $owners[0] : 'resources/js';

        return "{$owner}/components/{$type}";
    }

    /**
     * Writes the components, and the files that now use them.
     *
     * @param  list<ExtractedComponent>  $components
     * @param  array<string, TreeFile>  $files
     * @param  CodebaseTree  $tree
     * @param  string  $project
     */
    private function write(array $components, array $files, CodebaseTree $tree, string $project): void
    {
        $edits = [];
        $uses = [];
        $candidates = [];

        foreach ($components as $component) {
            $tree->textFile($project.$component->path)->rewriteText($component->code());

            foreach ($component->occurrences as $position => $occurrence) {
                $path = $occurrence->file->path;
                $element = $occurrence->element;

                $edits[$path][] = SourceEdit::between($element->start, $element->end, $component->usageAt($position));

                $uses[$path][$component->path] = $component->path;

                $candidates[$path] = [...$candidates[$path] ?? [], ...$component->innerComponents()];
            }
        }

        foreach ($edits as $path => $changes) {
            $file = new VueFile($path, $files[$path]->committedCode());
            $names = array_values(array_unique($candidates[$path]));

            $files[$path]->rewriteText(VueFileRewriter::rewritten($file, $changes, array_values($uses[$path]), $names));
        }
    }

    // ----------[ Tests ]----------

    /**
     * Every place uses the component, which holds what they share.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'Markup of two domains becomes a shared component by its given name, with props, an event and a slot.',
                        new ComponentExtractor([
                            'domain/Notes/resources/js/components/list/NoteCard.vue:14' => 'RecordSummary',
                        ]),
                        self::inFixtures(
                            'TwoDomains/domain/Notes/resources/js/components/list/NoteCard.vue',
                            'TwoDomains/domain/Tasks/resources/js/components/list/TaskCard.vue',
                            'TwoDomains/resources/js/components/display/RecordSummary.vue',
                            'TwoDomains/resources/js/components/feedback/Badge.vue',
                        ),
                    ),
                    new ToolFixtureCase(
                        'Markup that stands twice in one file becomes a component of its domain by the name it suggests.',
                        new ComponentExtractor(),
                        self::inFixtures(
                            'OneFile/domain/Scripts/resources/js/components/feedback/ScriptNotice.vue',
                            'OneFile/domain/Scripts/resources/js/components/reader/ScriptReader.vue',
                        ),
                    ),
                    new ToolFixtureCase(
                        'Markup of one page becomes a partial of that page, and an import nothing uses is dropped.',
                        new ComponentExtractor(),
                        self::inFixtures(
                            'OnePage/resources/js/pages/setups/Copying.vue',
                            'OnePage/resources/js/pages/setups/Folder.vue',
                            'OnePage/resources/js/pages/setups/partials/LoadingText.vue',
                        ),
                    ),
                    new ToolFixtureCase(
                        'A referenced element, one a style block styles and a bare box around other content are left.',
                        new ComponentExtractor(),
                        self::inFixtures(
                            'Left/resources/js/components/form/NameField.vue',
                            'Left/resources/js/components/form/PathField.vue',
                        ),
                    ),
                ];
            }

            /**
             * @param  string  ...$paths
             * @return list<string>
             */
            private static function inFixtures(string ...$paths): array
            {
                $folder = 'tests/Fixtures/RefactorTools/ExtractComponents';

                return array_map(static fn (string $path): string => "{$folder}/{$path}", array_values($paths));
            }
        };
    }
}
