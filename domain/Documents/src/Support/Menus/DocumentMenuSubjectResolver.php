<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Menus;

use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the document a context menu was asked for, as the viewer may read it.
 *
 * @extends AbstractResolver<DocumentMenuSubject>
 */
#[Scoped]
final class DocumentMenuSubjectResolver extends AbstractResolver
{
    public function __construct(
        private readonly RecordMenuTargetData $target,
        #[Resolver]
        private readonly DocumentResolver $documentResolver,
    ) {}

    /**
     * @throws DocumentMissing
     */
    protected function resolveValue(): DocumentMenuSubject
    {
        return new DocumentMenuSubject($this->documentResolver->numberFor($this->target->id)->resolve());
    }
}
