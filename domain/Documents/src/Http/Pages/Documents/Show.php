<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use App\Http\Components\Record\RecordPage;
use Domain\Documents\Http\Pages\Documents\ShowFields as DocumentPageDataFields;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

use App\Web\Attributes\RecordScoped;
use App\Web\Creation\Buildable;

#[RecordScoped('document')]
#[TypeScript]
final class Show extends RecordPage
{
    /** @use Buildable<DocumentPageDataFields> */
    use Buildable;

    protected const string TITLE = 'Document';

    protected const string FIELDS = DocumentPageDataFields::class;
}
