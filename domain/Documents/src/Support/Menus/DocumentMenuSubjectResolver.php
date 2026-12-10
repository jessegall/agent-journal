<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Menus;

use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Support\Resolver\AbstractResolver;
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the document a context menu was asked for, as the viewer may read it.
 *
 * @extends AbstractResolver<DocumentMenuSubject>
 *
 * @deprecated
 */
#[Scoped]
final class DocumentMenuSubjectResolver extends AbstractResolver
{
    public function __construct(private readonly RecordMenuTargetData $target) {}

    /**
     * @throws DocumentMissing
     */
    protected function resolveValue(): DocumentMenuSubject
    {
        $id = $this->target->id;
        $missing = DocumentMissing::identified($id);
        $document = DocumentResolver::option($id)->resolve()->getOrThrow($missing);

        return new DocumentMenuSubject($document->number);
    }
}
