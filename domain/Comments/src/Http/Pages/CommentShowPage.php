<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Pages;

use App\Http\Attributes\DataResolver;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\ShowsRecordReader;
use Domain\Comments\Http\Layouts\CommentsPageLayout;
use Domain\Comments\Http\Requests\CommentRequest;
use Domain\Comments\Http\Resolvers\CommentReaderResolver;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One comment beside the list. Opening it changes nothing.
 */
#[TypeScript]
final class CommentShowPage extends CommentsPageLayout
{
    use ShowsRecordReader;

    #[Hidden, FromContainer(CommentRequest::class)]
    public CommentRequest $request;

    #[DataResolver(CommentReaderResolver::class)]
    public RecordReaderData $reader;
}
