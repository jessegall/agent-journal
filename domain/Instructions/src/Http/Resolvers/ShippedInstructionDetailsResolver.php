<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Resolvers;

use App\Http\Data\EditorDetailData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Instructions\Http\Requests\ShippedInstructionRequest;
use Domain\Instructions\Support\AudienceDetailBuilder;
use Override;

/**
 * Who ships the instruction the address names and whom it is for.
 *
 * @implements PageResolver<list<EditorDetailData>>
 */
final readonly class ShippedInstructionDetailsResolver implements PageResolver
{
    public function __construct(private ShippedInstructionRequest $request, private AudienceDetailBuilder $audience) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $piece = $this->request->piece();

        return [
            EditorDetailData::fact('author', __('core.editor.made_by'), $piece->section->label()),
            ...$this->audience->of($piece->key),
        ];
    }
}
