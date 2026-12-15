<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Instructions\Dtos\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Engine\Instructions\InstructionComposer;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Screens\Attributes\Route;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Instructions\Http\Layouts\InstructionsPageLayout;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of pieces of instructions, with the pieces the journal and its domains ship on the landing page beside it,
 * each with how many agents read it.
 */
#[TypeScript]
#[Route('/instructions', 'instructions.index')]
final class InstructionsIndexPage extends InstructionsPageLayout
{
    #[Hidden, FromContainer(InstructionComposer::class)]
    public InstructionComposer $composer;

    #[Hidden, FromContainer(AgentsApi::class)]
    public AgentsApi $agents;

    #[Hidden, FromContainer(ActorsApi::class)]
    public ActorsApi $actors;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * That every agent reads the shipped pieces before the user's own, and that they cannot be changed here.
     *
     * @return Option<string>
     */
    #[Override]
    protected function landingLine(): Option
    {
        return new Some(__('instructions.shipped.subtitle'));
    }

    /**
     * The pieces the journal and its domains ship, read only, each with where it comes from and how many agents read it.
     *
     * @return list<ReaderSectionData>
     */
    #[Override]
    protected function landingSections(): array
    {
        $pieces = $this->composer->shippedPieces($this->current->actor());
        $keysOfAgents = $this->keysOfAgents();
        $lines = [];

        foreach ($pieces as $piece) {
            $lines[] = self::lineOf($piece, self::readerCountOf($piece, $keysOfAgents));
        }

        return [
            ReaderSectionData::from(['title' => __('instructions.shipped.title'), 'lines' => $lines]),
        ];
    }

    /**
     * The keys of the pieces each agent reads.
     *
     * @return list<list<string>>
     */
    private function keysOfAgents(): array
    {
        $keys = [];

        foreach ($this->agents->actorIds() as $actorId) {
            $keys[] = $this->composer->keysFor($this->actors->findOrFail($actorId));
        }

        return $keys;
    }

    /**
     * How many agents read the piece.
     *
     * @param  Instruction  $piece
     * @param  list<list<string>>  $keysOfAgents
     * @return int
     */
    private static function readerCountOf(Instruction $piece, array $keysOfAgents): int
    {
        $count = 0;

        foreach ($keysOfAgents as $keys) {
            $count += (int) in_array($piece->key, $keys, true);
        }

        return $count;
    }

    /**
     * One piece: its name, where it comes from and how many agents read it.
     */
    private static function lineOf(Instruction $piece, int $count): ReaderLineData
    {
        $source = self::sourceOf($piece->section);
        $note = trans_choice('instructions.shipped.note', $count, ['source' => $source, 'count' => $count]);

        return ReaderLineData::from(['text' => $piece->label(), 'note' => $note]);
    }

    /**
     * Who ships a piece of that section, in words.
     */
    private static function sourceOf(InstructionSection $section): string
    {
        if ($section->is(InstructionSection::Journal)) {
            return __('instructions.shipped.source.journal');
        }

        return __('instructions.shipped.source.domain');
    }
}
