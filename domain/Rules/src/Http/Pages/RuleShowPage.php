<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Rules\Http\Layouts\RulesPageLayout;
use Domain\Rules\Http\Requests\RuleRequest;
use Domain\Rules\Http\Resolvers\RuleReaderResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One rule beside the list. Opening it changes nothing.
 */
#[TypeScript]
final class RuleShowPage extends RulesPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(RuleRequest::class)]
    public RuleRequest $request;

    #[DataResolver(RuleReaderResolver::class)]
    public RecordReaderData $reader;
}
