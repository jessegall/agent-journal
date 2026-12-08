<?php

declare(strict_types=1);

namespace Domain\Reporting\Http\Pages\Resolvers;

use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The update reports switch as a list item, its line saying whether the reporter is on.
 *
 * @extends PageDataResolver<ListPageItemData>
 */
#[Scoped]
final class SwitchItemDataResolver extends PageDataResolver
{
    public function __construct(private readonly ReporterSwitchDataResolver $reporter) {}

    protected function resolveValue(): ListPageItemData
    {
        $isOn = $this->reporter->resolve()->isOn;
        $line = $isOn ? 'On. A report is filed every few hours.' : 'Off. No reports are filed.';

        return ListPageItemData::from(['key' => 'update-reports', 'label' => 'Update reports', 'line' => $line]);
    }
}
