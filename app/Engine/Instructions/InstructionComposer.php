<?php

declare(strict_types=1);

namespace App\Engine\Instructions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ClassSelection;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\JournalClass;
use App\Engine\Instructions\Attributes\PlaceholderKey;
use App\Engine\Instructions\Contracts\InstructionPlaceholder;
use App\Engine\Instructions\Contracts\InstructionSource;
use App\Engine\Instructions\Contracts\ShippedTextSource;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Contracts\CurrentWalk;
use Closure;
use Override;
use Illuminate\Container\Attributes\Scoped;

/**
 * Puts an actor's instructions together into one text: every source's pieces the filters leave, sorted by part and key,
 * each under a line that names it, with the placeholders filled.
 */
#[Scoped]
final readonly class InstructionComposer implements Contracts\InstructionComposer
{
    public function __construct(
        private Journal $journal,
        private PlaceholderFiller $filler,
        private InstructionReader $reader,
        private RefusedKeyReader $refusedKeys,
        private CurrentWalk $walk,
    ) {}

    /**
     * The actor's instructions as one text; the files its driver reads itself come last, as they are.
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
        return $this->givenAmong($this->piecesFor($actor), $actor);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readingOrderOf(InstructionSource $source, Actor $actor): array
    {
        return $this->givenAmong($source->instructionsFor($actor), $actor);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function filled(string $text, Option $reader = new None()): string
    {
        $placeholders = $this->placeholders();
        $known = $this->filler->withoutUnknown($text, array_keys($placeholders));

        return $reader
            ->map($this->filler->fill($known, ?, $placeholders))
            ->getOrElse($this->filler->withoutPlaceholders($text));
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
    public function shippedPieces(Actor $actor): array
    {
        return $this->sortedPiecesFor($actor, static fn (Instruction $piece): bool => $piece->isShipped());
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
        // The same for every agent, so a walk over many of them reads it once.
        $shipped = $this->walk->remember('shipped-instructions', $this->shippedNow(...));

        $written = $this->journal->extensions()
            ->implementing(InstructionSource::class)
            ->gather(static fn (InstructionSource $source): array => $source->instructionsFor($actor));

        return [...$shipped, ...$written];
    }

    /**
     * The shipped pieces as they are now.
     *
     * @return list<Instruction>
     */
    private function shippedNow(): array
    {
        return $this->withChangedTexts($this->reader->shippedPieces($this->journal->domains()->make()));
    }

    /**
     * The shipped pieces, each with the text a user wrote over it where one did.
     *
     * @param  list<Instruction>  $pieces
     * @return list<Instruction>
     */
    private function withChangedTexts(array $pieces): array
    {
        $texts = $this->changedTexts();

        return array_map(
            static fn (Instruction $piece): Instruction => $piece->withText($texts[$piece->key] ?? $piece->text),
            $pieces,
        );
    }

    /**
     * The text of each changed piece, by its key, from every source.
     *
     * @return array<string, string>
     */
    private function changedTexts(): array
    {
        $texts = [];

        foreach ($this->journal->extensions()->implementing(ShippedTextSource::class)->make() as $source) {
            $texts = [...$texts, ...$source->changedTexts()];
        }

        return $texts;
    }

    /**
     * Those of the pieces the actor gets after the filters, in reading order and with the placeholders filled.
     *
     * @param  list<Instruction>  $pieces
     * @param  Actor  $actor
     * @return list<Instruction>
     */
    private function givenAmong(array $pieces, Actor $actor): array
    {
        if ($pieces === []) {
            return [];
        }

        $refusedKeys = $this->refusedKeys->refusedKeysFor($actor);
        $placeholders = $this->placeholders();

        $given = self::sorted(
            $pieces,
            static fn (Instruction $piece): bool => ! self::isSwitchable($piece)
                || ! in_array($piece->key, $refusedKeys, true),
        );

        return array_map($this->filledFor(?, $actor, $placeholders), $given);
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
        return self::sorted($this->piecesFor($actor), $isKept);
    }

    /**
     * The pieces the test keeps, in reading order.
     *
     * @param  list<Instruction>  $pieces
     * @param  Closure(Instruction): bool  $isKept
     * @return list<Instruction>
     */
    private static function sorted(array $pieces, Closure $isKept): array
    {
        return collect($pieces)->filter($isKept)->sort(self::inOrder(...))->values()->all();
    }

    /**
     * The piece with the placeholders filled for the actor; a file its driver reads itself stays as it is.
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
     * Every placeholder by its key; a domain's goes before the journal's of the same key.
     *
     * @return array<string, InstructionPlaceholder>
     */
    private function placeholders(): array
    {
        $named = $this->journal->extensions()->implementing(InstructionPlaceholder::class);
        $ofDomains = $named->ownedBy($this->journal->domains()->names());
        $ofJournal = $named->ownedBy([JournalClass::ENGINE]);

        $placeholders = [];

        $keyed = ClassSelection::joined($ofDomains, $ofJournal)->groupedBy(PlaceholderKey::class, 'key');

        foreach ($keyed as $key => $group) {
            $placeholders[$key] = $group->all()[0]->make();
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
     * Orders two pieces by their section, then by their key; files keep the order they came in.
     */
    private static function inOrder(Instruction $first, Instruction $second): int
    {
        if ($first->isFile() && $second->isFile()) {
            return 0;
        }

        $firstPosition = [$first->section->value, $first->position, $first->key];

        return $firstPosition <=> [$second->section->value, $second->position, $second->key];
    }

    /**
     * The piece under the line that names it.
     */
    private static function sectionOf(Instruction $piece): string
    {
        return "=== {$piece->key} ===\n\n{$piece->text}";
    }
}
