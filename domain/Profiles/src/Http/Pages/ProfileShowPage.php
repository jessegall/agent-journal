<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Profiles\Http\Layouts\ProfilesPageLayout;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Domain\Profiles\Http\Resolvers\ProfileReaderResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One profile beside the list. Opening it changes nothing.
 */
#[TypeScript]
final class ProfileShowPage extends ProfilesPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(ProfileRequest::class)]
    public ProfileRequest $request;

    #[DataResolver(ProfileReaderResolver::class)]
    public RecordReaderData $reader;
}
