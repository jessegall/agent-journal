<?php

declare(strict_types=1);

namespace Domain\Scripts\Data;

use App\Http\Data\RecordReaderData;
use Domain\Scripts\Models\Script;

/**
 * A script as the reader beside its list shows it, built from the model.
 */
final class ScriptReaderData extends RecordReaderData
{
    private const string READER_META = 'Script';

    /**
     * The script with its owner and its source.
     */
    public static function fromScript(Script $script): RecordReaderData
    {
        return self::titled($script->name)->withMeta(self::READER_META);
    }
}
