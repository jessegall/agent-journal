<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Frontend;

use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\DeepMarkup;
use Tests\Architecture\Support\TemplateDepth;
use Tests\Architecture\Support\VueAttribute;
use Tests\Architecture\Support\VueElement;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\Exceptions\MarkupLeft;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\SourceEdit;
use Tools\Refactoring\PHP\Support\Vue\PieceComponent;
use Tools\Refactoring\PHP\Support\Vue\PieceDraft;
use Tools\Refactoring\PHP\Support\Vue\PieceDrafter;
use Tools\Refactoring\PHP\Support\Vue\ScriptTypeReader;
use Tools\Refactoring\PHP\Support\Vue\TemplatePiece;
use Tools\Refactoring\PHP\Support\Vue\VueFile;
use Tools\Refactoring\PHP\Support\Vue\VueFileRewriter;
use Tools\Refactoring\PHP\Support\Vue\VueTree;

/**
 * Fixes what TemplateDepthValidator finds: moves a piece of each template that nests too deep to a component of its own, with what
 * it reads as props and what it calls as events. A list gives a piece its name and the sentence of its doc comment:
 * `<file>:<line> <Name> <sentence>`, and says a type the code does not write: `<file> <name>: <type>`. What cannot move safely is left, with the reason.
 */
final class TemplateFlattener extends RefactorTool implements ArgumentReceiver
{
    /**
     * The most a component is given and hands back.
     */
    private const int WEIGHT_LIMIT = 6;

    /**
     * The elements a component draws at least.
     */
    private const int ELEMENT_MINIMUM = 2;

    // ----------[ Steps ]----------

    /**
     * @param  array<string, array{string, string}>  $names  the name and the sentence of a component by the place of its piece
     * @param  array<string, array<string, string>>  $types  the types of names whose type a file does not write, by the file
     */
    public function __construct(
        private readonly array $names = [],
        private readonly array $types = [],
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $names = [];
        $types = [];

        foreach ($arguments as $argument) {
            if (preg_match('/^(\S+\.vue)\s+(\w+): (.+)$/', trim($argument), $match) === 1) {
                $types[$match[1]][$match[2]] = $match[3];
            }

            if (preg_match('/^(\S+:\d+)\s+(\w+)\s*(.*)$/', trim($argument), $match) === 1) {
                $names[$match[1]] = [
                    $match[2],
                    $match[3],
                ];
            }
        }

        return new self($names, $types);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->flattenTemplates(...),
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function flattenTemplates(CodebaseTree $tree): void
    {
        $files = VueTree::of($tree);
        $types = new ScriptTypeReader($files->writtenCodeOf(...));
        $taken = $files->names();

        foreach ($files->paths() as $path) {
            $file = new VueFile($path, $files->codeOf($path));
            $components = $this->componentsFor($file, $types, $taken);

            array_push($taken, ...array_map(static fn (PieceComponent $component): string => $component->name, $components));

            $this->write($file, $components, $files);
        }
    }

    /**
     * A component for each piece of the file that has to move, the pieces apart from each other.
     *
     * @param  VueFile  $file
     * @param  ScriptTypeReader  $types
     * @param  list<string>  $taken  the names components have already
     * @return list<PieceComponent>
     */
    private function componentsFor(VueFile $file, ScriptTypeReader $types, array $taken): array
    {
        $deep = TemplateDepth::deepMarkupIn($file->template()?->content() ?? []);
        $components = [];

        foreach ($deep as $markup) {
            $isMoved = array_any(
                $components,
                static fn (PieceComponent $component): bool => $component->draft->piece->holds($markup->element),
            );

            if ($isMoved) {
                continue;
            }

            try {
                $component = $this->componentAt($file, $markup, $deep, $types, $taken);

                $components[] = $component;

                $taken[] = $component->name;

                echo "{$component->path} ({$component->summary()}): {$component->draft->piece->location()}\n";
            } catch (MarkupLeft $left) {
                echo "left, {$left->getMessage()}: {$file->path}:{$markup->element->line}\n";
            }
        }

        return $components;
    }

    /**
     * The component that takes the markup out: that of the piece the list names, else of the one that needs the least.
     *
     * @param  VueFile  $file
     * @param  DeepMarkup  $markup
     * @param  list<DeepMarkup>  $deep  all that stands too deep in the file
     * @param  ScriptTypeReader  $types
     * @param  list<string>  $taken
     * @return PieceComponent
     *
     * @throws MarkupLeft
     */
    private function componentAt(VueFile $file, DeepMarkup $markup, array $deep, ScriptTypeReader $types, array $taken): PieceComponent
    {
        $drafts = [];
        $reasons = [];

        foreach (self::piecesAround($file, $markup) as $piece) {
            try {
                $draft = PieceDrafter::draftOf($piece, $types, $this->types[$file->path] ?? []);

                if (isset($this->names[$piece->location()])) {
                    return $this->componentOf($draft, $types, $taken);
                }

                $drafts[] = $draft;
            } catch (MarkupLeft $left) {
                $reasons[] = $left->getMessage();
            }
        }

        $drafts = array_values(array_filter($drafts, static fn (PieceDraft $draft): bool => $draft->weight() <= self::WEIGHT_LIMIT));

        if ($drafts === []) {
            throw MarkupLeft::because(implode('; ', array_unique($reasons)) ?: 'every piece around it needs too much of its file');
        }

        $score = static fn (PieceDraft $draft): int => $draft->weight() - 2 * count(array_filter(
            $deep,
            static fn (DeepMarkup $other): bool => $draft->piece->holds($other->element),
        ));

        usort($drafts, static fn (PieceDraft $one, PieceDraft $other): int => $score($one) <=> $score($other));

        return $this->componentOf($drafts[0], $types, $taken);
    }

    /**
     * Each piece around the markup that is flat enough itself: an element, or all that stands in one, the largest first.
     *
     * @param  VueFile  $file
     * @param  DeepMarkup  $markup
     * @return list<TemplatePiece>
     */
    private static function piecesAround(VueFile $file, DeepMarkup $markup): array
    {
        $pieces = [];

        foreach ($markup->around as $level => $element) {
            $around = array_slice($markup->around, 0, $level);

            if ($level > 0 && ($element->isPlain() || $element->isComponent())) {
                $pieces[] = new TemplatePiece($file, [$element], $around);
            }

            $content = array_filter($element->content(), static fn (object $node): bool => $node instanceof VueElement);
            $isGroup = count($content) > 1 || (array_first($content)?->isTemplate() ?? false);
            $isWhole = $isGroup && count($content) === count($element->content());
            $isMovable = $isWhole && ! array_any($content, self::isNamedSlot(...));

            if ($isMovable && $content !== [] && $level + 1 < TemplateDepth::LIMIT) {
                $pieces[] = new TemplatePiece($file, array_values($content), [...$around, $element]);
            }
        }

        return array_values(array_filter(
            $pieces,
            static fn (TemplatePiece $piece): bool => $piece->isFlat() && count($piece->elements()) >= self::ELEMENT_MINIMUM,
        ));
    }

    /**
     * Whether the element is the content of a slot of the component around it.
     */
    private static function isNamedSlot(VueElement $element): bool
    {
        return array_any(
            $element->attributes,
            static fn (VueAttribute $attribute): bool => preg_match('/^(?:#|v-slot)/', $attribute->name) === 1,
        );
    }

    /**
     * @param  PieceDraft  $draft
     * @param  ScriptTypeReader  $types
     * @param  list<string>  $taken
     * @return PieceComponent
     *
     * @throws MarkupLeft
     */
    private function componentOf(PieceDraft $draft, ScriptTypeReader $types, array $taken): PieceComponent
    {
        $piece = $draft->piece;

        $listed = Option::fromArraysValue($this->names, $piece->location());
        $name = $listed->map(self::listedName(...))->getOrCall(static fn (): string => self::nameFor($piece));
        $sentence = $listed->map(self::listedSentence(...))->flatMap(Option::fromValue(...));

        throw_if(in_array($name, $taken, true), MarkupLeft::because("{$name} is taken, so give it another name with --list"));

        $words = ucfirst(strtolower(Str::headline($name)));
        $path = self::folderOf($piece->file)."/{$name}.vue";
        $component = new PieceComponent($path, $draft, $sentence->getOrElse("{$words}."), $types);

        $component->code();

        return $component;
    }

    /**
     * The name a line of the list gives a component.
     *
     * @param  array{string, string}  $entry
     * @return string
     */
    private static function listedName(array $entry): string
    {
        return $entry[0];
    }

    /**
     * The sentence a line of the list gives a component; empty when the line gives none.
     *
     * @param  array{string, string}  $entry
     * @return string
     */
    private static function listedSentence(array $entry): string
    {
        return $entry[1];
    }

    /**
     * A name from the mark of the piece, or from the slot it fills.
     *
     * @param  TemplatePiece  $piece
     * @return string
     *
     * @throws MarkupLeft
     */
    private static function nameFor(TemplatePiece $piece): string
    {
        foreach ($piece->nodes[0]->attributes as $attribute) {
            if (preg_match('/^:?data-([a-z-]+)$/', $attribute->name, $mark) === 1) {
                return Str::studly($mark[1]);
            }
        }

        foreach (array_reverse($piece->around) as $element) {
            foreach ($element->attributes as $attribute) {
                if (preg_match('/^#(\w+)/', $attribute->name, $slot) === 1) {
                    return $piece->file->name().ucfirst($slot[1]);
                }
            }
        }

        throw MarkupLeft::because("nothing suggests a name for {$piece->location()}, so give it one with --list");
    }

    /**
     * The partials of the page, the folder of the component, or the parts of a layout.
     */
    private static function folderOf(VueFile $file): string
    {
        $page = $file->pageFolder();

        return match (true) {
            $page !== null => "{$page}/partials",
            str_contains($file->path, '/layouts/') => "{$file->owner()}/components/layout",
            default => dirname($file->path),
        };
    }

    /**
     * Writes the components, and the file that now uses them.
     *
     * @param  VueFile  $file
     * @param  list<PieceComponent>  $components
     * @param  VueTree  $files
     */
    private function write(VueFile $file, array $components, VueTree $files): void
    {
        if ($components === []) {
            return;
        }

        $edits = [];
        $used = [];

        foreach ($components as $component) {
            $piece = $component->draft->piece;

            $edits[] = SourceEdit::between($piece->start(), $piece->end(), $component->usage());

            foreach ($component->draft->declarations as $declaration) {
                $edits[] = SourceEdit::removing($declaration->start, $declaration->end + 1);
            }

            array_push($used, ...$component->draft->imports, ...$component->draft->types);

            $files->write($component->path, $component->code());
        }

        $paths = array_map(static fn (PieceComponent $component): string => $component->path, $components);

        $files->write($file->path, VueFileRewriter::rewritten($file, $edits, $paths, array_values(array_unique($used))));
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * The folder.
             */
            private const string FOLDER = 'tests/Fixtures/RefactorTools/FlatTemplates';

            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A piece moves with its types, what it calls becomes an event, and a constant only it uses goes along.',
                        new TemplateFlattener([
                            'domain/Notes/resources/js/components/list/NoteGroups.vue:27' => [
                                'NoteGroup',
                                'One group of notes.',
                            ],
                        ]),
                        [
                            self::FOLDER.'/Moved/domain/Notes/resources/js/components/list/NoteGroup.vue',
                            self::FOLDER.'/Moved/domain/Notes/resources/js/components/list/NoteGroups.vue',
                        ],
                    ),
                    new ToolFixtureCase(
                        'A piece that changes the value of a form is left.',
                        new TemplateFlattener(),
                        [
                            self::FOLDER.'/Left/resources/js/pages/notes/Create.vue',
                        ],
                    ),
                    new ToolFixtureCase(
                        'A piece that asks which slots its file was given is left.',
                        new TemplateFlattener(),
                        [
                            self::FOLDER.'/Left/resources/js/pages/notes/Head.vue',
                        ],
                    ),
                ];
            }
        };
    }
}
