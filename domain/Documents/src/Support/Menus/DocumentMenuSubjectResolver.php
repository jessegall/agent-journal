<?php

declare(strict_types=1);

namespace Domain\Documents\Support\Menus;

use App\Http\Navigation\Layout\Data\RecordMenuTargetData;
use App\Http\Pages\Resolver;
use Domain\Documents\Exceptions\DocumentMissing;
use Domain\Documents\Models\Document;

/**
 * Reads the document a context menu was asked for, as the viewer may read it.
 *
 * @extends Resolver<DocumentMenuSubject>
 */
final class DocumentMenuSubjectResolver extends Resolver
{
    public function __construct(private readonly RecordMenuTargetData $target) {}

    /**
     * @throws DocumentMissing
     */
    public function resolve(): DocumentMenuSubject
    {
        return new DocumentMenuSubject(Document::resolveNumberOf($this->target->id));
    }
}
