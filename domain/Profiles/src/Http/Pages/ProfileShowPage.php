<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Profiles\Http\Layouts\ProfilesPageLayout;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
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

    #[RecordReader(ProfileRequest::class)]
    public ClosureLazy|RecordReaderData $reader;
}
