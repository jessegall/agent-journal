<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Data\AddableToolkitsData;
use Domain\Toolkits\Data\ToolkitEditorData;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Support\EntryUsageReader;
use Override;

/**
 * Reads every toolkit to add one from a phone.
 *
 * @implements PageResolver<AddableToolkitsData>
 */
final readonly class AddableToolkitsResolver implements PageResolver
{
    /**
     * The toolkits by name.
     */
    #[Override]
    public function resolve(): AddableToolkitsData
    {
        $toolkits = ToolkitEntry::query()->available()->forType(EntryType::Toolkit)->orderedByName()->get();

        return AddableToolkitsData::from([
            'title' => __('toolkits.chooser.title'),
            'newToolkit' => ToolkitEditorData::action(ToolkitEditorData::CREATE),
            'items' => new EntryUsageReader()->itemsOf($toolkits->values()->all()),
        ]);
    }
}
