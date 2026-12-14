<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Pages;

use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Screens\Attributes\Route;
use Domain\Comments\Http\Layouts\CommentsPageLayout;
use Domain\Comments\Http\Requests\CommentRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One comment beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/comments/{comment}', 'comments.show')]
final class CommentShowPage extends CommentsPageLayout
{
    use HasRecordReader;

    #[Hidden, FromContainer(CommentRequest::class)]
    public CommentRequest $request;

    #[RecordReader(CommentRequest::class)]
    public ClosureLazy|RecordReaderData $reader;
}
