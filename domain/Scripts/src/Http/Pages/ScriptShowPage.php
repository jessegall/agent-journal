<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Scripts\Http\Layouts\ScriptsPageLayout;
use Domain\Scripts\Http\Requests\ScriptRequest;
use Domain\Scripts\Http\Resolvers\ScriptReaderResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One script beside the list. Opening it changes nothing.
 */
#[TypeScript]
final class ScriptShowPage extends ScriptsPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(ScriptRequest::class)]
    public ScriptRequest $request;

    #[DataResolver(ScriptReaderResolver::class)]
    public RecordReaderData $reader;
}
