<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Contracts\ShippedRecord;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The mark of a changed shipped record, and the words and actions of the view that compares it with the original.
 */
#[TypeScript]
final class ShippedStateData extends JournalData
{
    /**
     * @param  bool  $isNewVersion
     * @param  string  $mark  what the mark and the view are called
     * @param  string  $viewLabel
     * @param  string  $mineLabel
     * @param  string  $originalLabel
     * @param  string  $staysLabel
     * @param  Option<PageActionData>  $reset  none while a new version waits
     * @param  Option<PageActionData>  $take  none unless a new version came
     * @param  Option<PageActionData>  $keep  none unless a new version came
     */
    public function __construct(
        public readonly bool $isNewVersion,
        public readonly string $mark,
        public readonly string $viewLabel,
        public readonly string $mineLabel,
        public readonly string $originalLabel,
        public readonly string $staysLabel,
        public readonly Option $reset,
        public readonly Option $take,
        public readonly Option $keep,
    ) {}

    /**
     * The state of the record; none while it stands as shipped.
     *
     * @param  ShippedRecord  $record
     * @param  string  $recordId
     * @param  ShippedCommands  $commands
     * @return Option<self>
     */
    public static function of(ShippedRecord $record, string $recordId, ShippedCommands $commands): Option
    {
        $changed = $record->changedParts();

        if ($changed === []) {
            return new None();
        }

        $newParts = $record->partsWithNewVersion();
        $isNewer = $newParts !== [];
        $newLabel = __('core.shipped.new_version');

        return new Some(self::from([
            'isNewVersion' => $isNewer,
            'mark' => $isNewer ? $newLabel : __('core.shipped.changed'),
            'viewLabel' => __('core.shipped.view_original'),
            'mineLabel' => __('core.shipped.yours'),
            'originalLabel' => $isNewer ? $newLabel : __('core.shipped.original'),
            'staysLabel' => __('core.shipped.stays'),
            'reset' => Option::when(
                ! $isNewer,
                static fn () => $commands->resetOf($recordId, $changed, __('core.shipped.reset')),
            ),
            'take' => Option::when($isNewer, static fn () => $commands->takeOf($recordId, $newParts)),
            'keep' => Option::when($isNewer, static fn () => $commands->keepOf($recordId, $newParts)),
        ]));
    }
}
