<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Texts\Dto\ComparedLine;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Lines of one side that are shown together; a run with a folded label stands closed behind it.
 */
#[TypeScript]
final class ShippedRunData extends JournalData
{
    /**
     * The lines kept in sight on each side of a different one.
     */
    private const int CONTEXT = 3;

    /**
     * The fewest lines worth folding away.
     */
    private const int FOLDED_LINE_MINIMUM = 3;

    /**
     * @param  list<ShippedLineData>  $lines
     * @param  Option<string>  $foldedLabel
     */
    public function __construct(
        #[DataCollectionOf(ShippedLineData::class)]
        public readonly array $lines,
        public readonly Option $foldedLabel,
    ) {}

    /**
     * The lines of one side in runs, those far from any difference folded away.
     *
     * @param  list<ComparedLine>  $lines
     * @return list<self>
     */
    public static function listOf(array $lines): array
    {
        $runs = [];
        $shown = [];
        $far = [];

        foreach ($lines as $place => $line) {
            if (! self::isNearDifference($lines, $place)) {
                $far[] = $line;

                continue;
            }

            [$runs, $shown] = self::closed($runs, $shown, $far);

            $shown[] = $line;

            $far = [];
        }

        [$runs, $shown] = self::closed($runs, $shown, $far);

        if ($shown !== []) {
            $runs[] = self::of($shown, new None());
        }

        return $runs;
    }

    /**
     * The runs and the lines in sight once the far lines are folded away, or join those in sight when too few.
     *
     * @param  list<self>  $runs
     * @param  list<ComparedLine>  $shown
     * @param  list<ComparedLine>  $far
     * @return array{list<self>, list<ComparedLine>}
     */
    private static function closed(array $runs, array $shown, array $far): array
    {
        if (count($far) < self::FOLDED_LINE_MINIMUM) {
            return [$runs, [...$shown, ...$far]];
        }

        if ($shown !== []) {
            $runs[] = self::of($shown, new None());
        }

        $label = trans_choice('core.shipped.same_lines', count($far));

        $runs[] = self::of($far, new Some($label));

        return [$runs, []];
    }

    /**
     * Whether a different line stands at the place or close to it.
     *
     * @param  list<ComparedLine>  $lines
     * @param  int  $place
     * @return bool
     */
    private static function isNearDifference(array $lines, int $place): bool
    {
        $from = max(0, $place - self::CONTEXT);
        $near = array_slice($lines, $from, $place + self::CONTEXT + 1 - $from);

        return array_any($near, static fn (ComparedLine $line): bool => $line->isDifferent);
    }

    /**
     * A run of the lines.
     *
     * @param  list<ComparedLine>  $lines
     * @param  Option<string>  $foldedLabel
     * @return self
     */
    private static function of(array $lines, Option $foldedLabel): self
    {
        return self::from([
            'lines' => array_map(
                static fn (ComparedLine $line): ShippedLineData => ShippedLineData::from([
                    'text' => $line->text,
                    'isDifferent' => $line->isDifferent,
                ]),
                $lines,
            ),
            'foldedLabel' => $foldedLabel,
        ]);
    }
}
