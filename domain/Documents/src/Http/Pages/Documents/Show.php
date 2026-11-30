<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Components\Record\RecordPage;
use App\Web\Attributes\RecordScoped;
use App\Web\Creation\Buildable;
use Domain\Documents\Http\Pages\Documents\ShowFields as DocumentPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[RecordScoped('document')]
final class Show extends RecordPage
{
    /** @use Buildable<DocumentPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Document';

    protected const string FIELDS = DocumentPageDataFields::class;
}
