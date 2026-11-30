<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Web\Attributes\Optional;
use App\Web\Attributes\WindowOnly;
use App\Web\Creation\Buildable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript, WindowOnly, Optional]
final class BooksPaneData extends Data
{
    /** @use Buildable<BooksPaneDataFields> */
    use Buildable;

    protected const string FIELDS = BooksPaneDataFields::class;

    public function __construct(public readonly BookPreviewData $books) {}
}
