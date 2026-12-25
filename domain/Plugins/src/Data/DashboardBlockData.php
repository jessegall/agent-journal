<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Domain\Plugins\Enums\DashboardBlockType;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One block on a page of a dashboard. Each type of block extends it with the values only that type has.
 */
#[TypeScript]
abstract class DashboardBlockData extends JournalData
{
    /**
     * Every type of block, for the type a list of them has in TypeScript.
     */
    public const string ANY_BLOCK = DashboardSideBySideBlockData::class
        .'|'.DashboardCardBlockData::class
        .'|'.DashboardHeadingBlockData::class
        .'|'.DashboardTextBlockData::class
        .'|'.DashboardNumberBlockData::class
        .'|'.DashboardBarsBlockData::class
        .'|'.DashboardProgressBlockData::class
        .'|'.DashboardTableBlockData::class
        .'|'.DashboardListBlockData::class
        .'|'.DashboardFactsBlockData::class
        .'|'.DashboardCodeBlockData::class
        .'|'.DashboardFileBlockData::class
        .'|'.DashboardTrendBlockData::class
        .'|'.DashboardButtonBlockData::class
        .'|'.DashboardUnsupportedBlockData::class;

    #[Computed]
    abstract public DashboardBlockType $type { get; }
}
