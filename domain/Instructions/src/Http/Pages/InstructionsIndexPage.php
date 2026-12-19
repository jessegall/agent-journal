<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Screens\Attributes\Route;
use Domain\Instructions\Http\Layouts\InstructionsPageLayout;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of pieces of instructions, with the pieces the journal and its domains ship on the landing page beside it,
 * each leading to its text.
 */
#[TypeScript]
#[Route('/instructions', 'instructions.index')]
final class InstructionsIndexPage extends InstructionsPageLayout
{
    #[Hidden, FromContainer(InstructionComposer::class)]
    public InstructionComposer $composer;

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
     * The pieces the journal and its domains ship, read only, each with what it is for and the way to its text.
     *
     * @return list<ReaderSectionData>
     */
    #[Override]
    protected function landingSections(): array
    {
        $pieces = $this->composer->shippedPieces($this->current->actor());
        $lines = array_map(self::lineOf(...), $pieces);

        return [
            ReaderSectionData::from([
                'title' => __('instructions.shipped.title'),
                'lines' => $lines,
            ]),
        ];
    }

    /**
     * One piece: its name and what it is for, leading to its text.
     */
    private static function lineOf(Instruction $piece): ReaderLineData
    {
        $address = route('instructions.built-in', $piece->key);

        return ReaderLineData::linkingTo($piece->label(), $piece->firstSentence(), $address);
    }
}
