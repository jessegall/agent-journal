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
use App\Engine\Instructions\Dtos\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Engine\Instructions\Placeholders\JournalToolsPlaceholder;
use App\Engine\Instructions\Sources\JournalInstructionSource;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;

/**
 * Puts an actor's instructions together into one text: every source's pieces the filters leave, sorted by part and key,
 * each under a line that names it, with the placeholders filled.
 */
final readonly class InstructionComposer
{
    private const array ENGINE_SOURCES = [
        JournalInstructionSource::class,
    ];

    private const array ENGINE_PLACEHOLDERS = [
        JournalToolsPlaceholder::class,
    ];

    public function __construct(
        private DomainRegistry $domains,
        private Container $container,
        private PlaceholderFiller $filler,
    ) {}

    /**
     * The actor's instructions as one text; the project's own text comes last, as it is, with nothing filled in.
     */
    public function textFor(Actor $actor): string
    {
        $pieces = $this->keptPiecesFor($actor)->sort(self::inOrder(...));
        [$projectPieces, $journalPieces] = $pieces->partition(self::isProjectFile(...));
        $journalText = $this->filledTextOf($journalPieces, $actor);

        return self::joined($journalText, $projectPieces);
    }

    /**
     * Refuses a text that holds a placeholder nobody fills, naming those that exist.
     */
    public function assertPlaceholdersKnown(string $text): void
    {
        $this->filler->assertKnown($text, array_keys($this->placeholders()));
    }

    /**
     * The keys of the pieces the actor gets that a filter may leave out: the journal's, the domains' and the users'.
     *
     * @return list<string>
     */
    public function switchableKeys(Actor $actor): array
    {
        $pieces = $this->piecesFor($actor);
        $switchable = array_filter($pieces, self::isSwitchable(...));
        $keys = array_map(static fn (Instruction $piece): string => $piece->key, $switchable);
        $distinct = array_unique($keys);

        sort($distinct);

        return $distinct;
    }

    /**
     * The keys of the pieces the actor gets, after the filters.
     *
     * @return list<string>
     */
    public function keysFor(Actor $actor): array
    {
        $kept = $this->keptPiecesFor($actor);

        return $kept->map(static fn (Instruction $piece): string => $piece->key)->values()->all();
    }

    /**
     * The pieces the journal and the domains ship, the same for every actor, in their order.
     *
     * @return list<Instruction>
     */
    public function shippedPieces(Actor $actor): array
    {
        $all = $this->piecesFor($actor);

        return collect($all)->filter(self::isShipped(...))->sort(self::inOrder(...))->values()->all();
    }

    /**
     * What every placeholder stands for, by its key.
     *
     * @return array<string, string>
     */
    public function placeholderDescriptions(): array
    {
        return array_map(static fn (InstructionPlaceholder $placeholder): string => $placeholder->description(), $this->placeholders());
    }

    /**
     * Every piece the sources give the actor.
     *
     * @return list<Instruction>
     */
    private function piecesFor(Actor $actor): array
    {
        $sources = $this->domains->classesOf(InstructionSourceProvider::class, static fn (InstructionSourceProvider $domain): array => $domain->instructionSources());
        $pieces = [];

        foreach ([
            ...self::ENGINE_SOURCES,
            ...$sources,
        ] as $class) {
            $source = $this->container->make($class);

            array_push($pieces, ...$source->instructionsFor($actor));
        }

        return $pieces;
    }

    /**
     * The pieces the actor gets, after the filters.
     *
     * @return Collection<int, Instruction>
     */
    private function keptPiecesFor(Actor $actor): Collection
    {
        $all = $this->piecesFor($actor);

        return collect($all)->reject(fn (Instruction $piece): bool => $this->isRefused($actor, $piece));
    }

    /**
     * The pieces under their lines, with the placeholders filled for the actor.
     *
     * @param  Collection<int, Instruction>  $pieces
     * @return string
     */
    private function filledTextOf(Collection $pieces, Actor $actor): string
    {
        $sections = $pieces->map(self::sectionOf(...))->implode("\n\n");

        return $this->filler->fill($sections, $actor, $this->placeholders());
    }

    /**
     * The journal's text with the project's own files after it, as they are, leaving out what is empty.
     *
     * @param  Collection<int, Instruction>  $projectPieces
     * @return string
     */
    private static function joined(string $journalText, Collection $projectPieces): string
    {
        $texts = [
            $journalText,
            ...$projectPieces->map(self::sectionOf(...))->all(),
        ];

        $written = array_filter($texts, static fn (string $text): bool => $text !== '');

        return implode("\n\n", $written);
    }

    /**
     * Whether a filter leaves the piece out for the actor.
     */
    private function isRefused(Actor $actor, Instruction $piece): bool
    {
        $filters = $this->domains->classesOf(InstructionFilterProvider::class, static fn (InstructionFilterProvider $domain): array => $domain->instructionFilters());

        return array_any($filters, fn (string $class): bool => $this->filterOf($class)->rejects($actor, $piece));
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
        $classes = $this->domains->classesOf(InstructionPlaceholderProvider::class, static fn (InstructionPlaceholderProvider $domain): array => $domain->instructionPlaceholders());
        $placeholders = [];

        foreach ([
            ...$classes,
            ...self::ENGINE_PLACEHOLDERS,
        ] as $class) {
            $placeholder = $this->container->make($class);

            $placeholders[$placeholder->key()] ??= $placeholder;
        }

        return $placeholders;
    }

    /**
     * Whether a filter may leave the piece out: one of the journal, a domain or a user, never the brief or the project's.
     */
    private static function isSwitchable(Instruction $piece): bool
    {
        return $piece->section->value <= InstructionSection::User->value;
    }

    /**
     * Whether the piece is a file of the project itself.
     */
    private static function isProjectFile(Instruction $piece): bool
    {
        return $piece->section === InstructionSection::Project;
    }

    /**
     * Whether the journal or a domain ships the piece.
     */
    private static function isShipped(Instruction $piece): bool
    {
        return $piece->section->value <= InstructionSection::Domain->value;
    }

    /**
     * Orders two pieces by their section, then by their key; the project's own files keep the order the program reads
     * them in.
     */
    private static function inOrder(Instruction $first, Instruction $second): int
    {
        $areProjectFiles = self::isProjectFile($first) && self::isProjectFile($second);

        if ($areProjectFiles) {
            return 0;
        }

        return [
            $first->section->value,
            $first->key,
        ] <=> [
            $second->section->value,
            $second->key,
        ];
    }

    /**
     * The piece under the line that names it.
     */
    private static function sectionOf(Instruction $piece): string
    {
        return "=== {$piece->key} ===\n\n{$piece->text}";
    }
}
