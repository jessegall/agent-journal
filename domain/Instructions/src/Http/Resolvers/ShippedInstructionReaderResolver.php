<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Resolvers;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Instructions\Http\Requests\ShippedInstructionRequest;
use Override;

/**
 * The shipped piece of instructions the address names, as the reader beside the list shows it.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class ShippedInstructionReaderResolver implements PageResolver
{
    public function __construct(private ShippedInstructionRequest $request) {}

    /**
     * The piece with who ships it and its text under its title, as it is written.
     */
    #[Override]
    public function resolve(): RecordReaderData
    {
        $piece = $this->request->piece();

        return RecordReaderData::titled($piece->label())
            ->withIcon(Icon::Book)
            ->withMeta($piece->section->label())
            ->withSubtitle(__('instructions.shipped.about'))
            ->withMarkdownBody($piece->textUnderTitle());
    }
}
