<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Scripts\Models\Script;

/**
 * A script as the reader beside its list shows it, built from the model.
 */
final class ScriptReaderData extends RecordReaderData
{
    /**
     * The script with its owner and its source.
     */
    public static function fromScript(Script $script): RecordReaderData
    {
        $reader = self::titled($script->name)->withIcon(Icon::Command)->withMeta(__('scripts.reader_meta'));

        foreach ($script->revisionUntilApproval() as $running) {
            return $reader->withSubtitle(__('scripts.reader_approved_runs', ['number' => $running->number]));
        }

        if ($script->missing === [] && $script->needsApproval()) {
            return $reader->withSubtitle(__('scripts.reader_needs_approval'));
        }

        if ($script->missing === []) {
            return $reader;
        }

        $sentence = __('scripts.reader_missing', ['words' => implode(', ', $script->missing)]);

        return $reader->withSubtitle($sentence);
    }
}
