<?php

declare(strict_types=1);

namespace Domain\Instructions\Data;

use App\Engine\Instructions\Dtos\Instruction;
use App\Engine\Instructions\Enums\InstructionSection;
use App\Enums\Icon;
use App\Http\Data\ReaderLineData;
use App\Http\Data\RecordReaderData;

/**
 * The pieces the journal and its domains ship, as a reader beside the list: read only, each with where it comes from and
 * how many agents read it.
 */
final class ShippedInstructionsReaderData extends RecordReaderData
{
    /**
     * The reader of the pieces, with the number of agents that read each, by the key of every piece.
     *
     * @param  list<Instruction>  $pieces
     * @param  array<string, int>  $reach
     * @return RecordReaderData
     */
    public static function of(array $pieces, array $reach): RecordReaderData
    {
        $lines = array_map(static fn (Instruction $piece): ReaderLineData => self::lineOf($piece, $reach[$piece->key]), $pieces);

        return self::titled(__('instructions.shipped.title'))
            ->withIcon(Icon::Book)
            ->withSubtitle(__('instructions.shipped.subtitle'))
            ->withSection(__('instructions.shipped.section'), $lines);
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
