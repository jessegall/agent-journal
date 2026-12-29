<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Settings\Data\SettingData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The two settings of one model: from which task it is for, and up to which one it is handed by itself.
 */
#[TypeScript]
final class ModelLevelData extends JournalData
{
    public function __construct(public readonly SettingData $from, public readonly SettingData $upTo) {}
}
