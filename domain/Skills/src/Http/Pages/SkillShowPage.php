<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Skills\Http\Layouts\SkillsPageLayout;
use Domain\Skills\Http\Requests\SkillRequest;
use Domain\Skills\Http\Resolvers\SkillReaderResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One skill beside the list. Opening it changes nothing.
 */
#[TypeScript]
final class SkillShowPage extends SkillsPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(SkillRequest::class)]
    public SkillRequest $request;

    #[DataResolver(SkillReaderResolver::class)]
    public RecordReaderData $reader;
}
