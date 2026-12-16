<?php

declare(strict_types=1);

namespace Domain\Toolkits\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Data\ToolkitAdditionsData;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Support\EntryUsageReader;
use Override;

/**
 * Reads every toolkit to add one from a phone.
 *
 * @implements PageResolver<ToolkitAdditionsData>
 */
final readonly class ToolkitAdditionsResolver implements PageResolver
{
    /**
     * The toolkits by name.
     */
    #[Override]
    public function resolve(): ToolkitAdditionsData
    {
        $toolkits = ToolkitEntry::query()->available()->ofType(EntryType::Toolkit)->orderedByName()->get();

        return ToolkitAdditionsData::from([
            'items' => new EntryUsageReader()->itemsOf(array_values($toolkits->all())),
        ]);
    }
}
