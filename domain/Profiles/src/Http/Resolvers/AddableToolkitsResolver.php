<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Http\Data\PageActionData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Contracts\ToolkitsApi;
use Domain\Toolkits\Data\AddableToolkitsData;
use Override;

/**
 * Reads every toolkit to add one from a phone.
 *
 * @implements PageResolver<AddableToolkitsData>
 */
final readonly class AddableToolkitsResolver implements PageResolver
{
    public function __construct(private ToolkitsApi $toolkits) {}

    /**
     * The toolkits by name.
     */
    #[Override]
    public function resolve(): AddableToolkitsData
    {
        return AddableToolkitsData::from([
            'title' => __('toolkits.chooser.title'),
            'openToolkits' => PageActionData::visit(__('toolkits.chooser.open_toolkits'), route('toolkits.index')),
            'items' => $this->toolkits->catalogue(),
        ]);
    }
}
