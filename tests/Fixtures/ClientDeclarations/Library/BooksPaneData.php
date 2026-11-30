<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Http\Components\Component\NativeRenderer;
use App\Http\Components\Native\NativeWindow;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript, NativeRenderer, \App\Web\Attributes\WindowOnly, \App\Web\Attributes\Optional]
final class BooksPaneData extends NativeWindow
{
    /** @use \App\Web\Creation\Buildable<BooksPaneDataFields> */
    use \App\Web\Creation\Buildable;

    protected const string FIELDS = BooksPaneDataFields::class;

    protected const string RENDERER = 'pages/library/BooksPane';

    public function __construct(string $key, public readonly BookPreviewData $props)
    {
        parent::__construct($key);
    }
}
