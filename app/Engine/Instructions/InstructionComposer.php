<?php

declare(strict_types=1);

namespace App\Engine\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\DomainRegistry;
use App\Engine\Instructions\Contracts\InstructionFilter;
use App\Engine\Instructions\Contracts\InstructionFilterProvider;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Instructions\Contracts\InstructionPlaceholderProvider;
use App\Engine\Instructions\Contracts\InstructionSourceProvider;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Engine\Instructions\Placeholders\JournalToolsPlaceholder;
use App\Engine\Instructions\Sources\DomainInstructionSource;
use App\Engine\Instructions\Sources\JournalInstructionSource;
use Closure;
use Illuminate\Contracts\Container\Container;
use Override;

/**
 * Puts an actor's instructions together into one text: every source's pieces the filters leave, sorted by part and key,
 * each under a line that names it, with the placeholders filled.
 */
final readonly class InstructionComposer implements Contracts\InstructionComposer
{
    /**
     * The engine sources.
     */
    private const array ENGINE_SOURCES = [JournalInstructionSource::class, DomainInstructionSource::class];

    /**
     * The engine placeholders.
     */
    private const array ENGINE_PLACEHOLDERS = [JournalToolsPlaceholder::class];

    public function __construct(
        private DomainRegistry $domains,
        private Container $container,
        private PlaceholderFiller $filler,
    ) {}

    /**
     * The actor's instructions as one text; the files its program reads itself come last, as they are.
     */
    public function textFor(Actor $actor): string
    {
        return $this->textOf($this->readingOrderFor($actor));
    }

    /**
     * The pieces as one text, in reading order.
     *
     * @param  list<Instruction>  $pieces
     * @return string
     */
    public function textOf(array $pieces): string
    {
        usort($pieces, self::inOrder(...));

        $sections = array_map(self::sectionOf(...), $pieces);

        return implode("\n\n", $sections);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readingOrderFor(Actor $actor): array
    {
        $placeholders = $this->placeholders();
        $pieces = [];

        foreach ($this->orderedPiecesFor($actor) as $piece) {
            $pieces[] = $this->filledFor($piece, $actor, $placeholders);
        }

        return $pieces;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function assertPlaceholdersKnown(string $text): void
    {
        $this->filler->assertKnown($text, array_keys($this->placeholders()));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function templatePieces(Actor $reader): array
    {
        $pieces = [];

        foreach ($this->sortedPiecesFor($reader, self::isSwitchable(...)) as $piece) {
            $pieces[] = $piece->withText($this->filler->withoutPlaceholders($piece->text));
        }

        return $pieces;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function switchableLabels(Actor $actor): array
    {
        $labels = [];

        foreach (array_filter($this->piecesFor($actor), self::isSwitchable(...)) as $piece) {
            $labels[$piece->key] = $piece->label();
        }

        asort($labels);

        return $labels;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shippedPieces(Actor $actor): array
    {
        return $this->sortedPiecesFor($actor, self::isShipped(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function placeholderDescriptions(): array
    {
        return array_map(
            static fn (InstructionPlaceholder $placeholder): string => $placeholder->description(),
            $this->placeholders(),
        );
    }

    /**
     * Every piece the sources give the actor.
     *
     * @param  Actor  $actor
     * @return list<Instruction>
     */
    private function piecesFor(Actor $actor): array
    {
        $sources = $this->domains->classesOf(
            InstructionSourceProvider::class,
            static fn (InstructionSourceProvider $domain): array => $domain->instructionSources(),
        );

        $pieces = [];

        foreach ([...self::ENGINE_SOURCES, ...$sources] as $class) {
            $source = $this->container->make($class);

            array_push($pieces, ...$source->instructionsFor($actor));
        }

        return $pieces;
    }

    /**
     * The pieces the actor gets after the filters, in reading order, as they are written.
     *
     * @param  Actor  $actor
     * @return list<Instruction>
     */
    private function orderedPiecesFor(Actor $actor): array
    {
        $refusedKeys = $this->refusedKeysFor($actor);

        return $this->sortedPiecesFor(
            $actor,
            static fn (Instruction $piece): bool => ! self::isSwitchable($piece)
                || ! in_array($piece->key, $refusedKeys, true),
        );
    }

    /**
     * The pieces the sources give the actor that the test keeps, in reading order.
     *
     * @param  Actor  $actor
     * @param  Closure(Instruction): bool  $isKept
     * @return list<Instruction>
     */
    private function sortedPiecesFor(Actor $actor, Closure $isKept): array
    {
        $all = $this->piecesFor($actor);

        return collect($all)->filter($isKept)->sort(self::inOrder(...))->values()->all();
    }

    /**
     * The piece with the placeholders filled for the actor; a file its program reads itself stays as it is.
     *
     * @param  Instruction  $piece
     * @param  Actor  $actor
     * @param  array<string, InstructionPlaceholder>  $placeholders
     * @return Instruction
     */
    private function filledFor(Instruction $piece, Actor $actor, array $placeholders): Instruction
    {
        if ($piece->isFile()) {
            return $piece;
        }

        $text = $this->filler->fill($piece->text, $actor, $placeholders);

        return $piece->withText($text);
    }

    /**
     * The keys of the pieces any filter leaves out for the actor, each filter called once.
     *
     * @param  Actor  $actor
     * @return list<string>
     */
    private function refusedKeysFor(Actor $actor): array
    {
        $classes = $this->domains->classesOf(
            InstructionFilterProvider::class,
            static fn (InstructionFilterProvider $domain): array => $domain->instructionFilters(),
        );

        $keys = [];

        foreach ($classes as $class) {
            array_push($keys, ...$this->filterOf($class)->refusedKeys($actor));
        }

        return $keys;
    }

    /**
     * The filter of the class.
     *
     * @param  class-string<InstructionFilter>  $class
     * @return InstructionFilter
     */
    private function filterOf(string $class): InstructionFilter
    {
        return $this->container->make($class);
    }

    /**
     * Every placeholder by its key; a domain's goes before the journal's of the same key.
     *
     * @return array<string, InstructionPlaceholder>
     */
    private function placeholders(): array
    {
        $classes = $this->domains->classesOf(
            InstructionPlaceholderProvider::class,
            static fn (InstructionPlaceholderProvider $domain): array => $domain->instructionPlaceholders(),
        );

        $placeholders = [];

        foreach ([...$classes, ...self::ENGINE_PLACEHOLDERS] as $class) {
            $placeholder = $this->container->make($class);

            $placeholders[$placeholder->key()] ??= $placeholder;
        }

        return $placeholders;
    }

    /**
     * Whether a filter may leave the piece out: one of the journal, a domain or a user, never the brief or a file.
     */
    private static function isSwitchable(Instruction $piece): bool
    {
        return $piece->section->value <= InstructionSection::User->value;
    }

    /**
     * Whether the journal or a domain ships the piece.
     */
    private static function isShipped(Instruction $piece): bool
    {
        return $piece->section->value <= InstructionSection::Domain->value;
    }

    /**
     * Orders two pieces by their section, then by their key; files keep the order they came in.
     */
    private static function inOrder(Instruction $first, Instruction $second): int
    {
        if ($first->isFile() && $second->isFile()) {
            return 0;
        }

        return [$first->section->value, $first->key] <=> [$second->section->value, $second->key];
    }

    /**
     * The piece under the line that names it.
     */
    private static function sectionOf(Instruction $piece): string
    {
        return "=== {$piece->key} ===\n\n{$piece->text}";
    }
}
