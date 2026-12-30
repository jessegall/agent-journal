<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Http\Attributes\RecordReader;
use App\Http\Data\RecordReaderData;
use App\Http\Layouts\Concerns\HasRecordReader;
use App\Http\Layouts\Concerns\SendsRecordParts;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Comments\Http\Layouts\CommentsPageLayout;
use Domain\Comments\Http\Requests\CommentRequest;
use Domain\Comments\Http\Requests\CommentShowRequest;
use Domain\Comments\Models\Comment;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One comment beside the list. Opening it changes nothing.
 */
#[TypeScript]
#[PageRequest(CommentShowRequest::class)]
#[Policy(Comment::class, Authorize::Read)]
#[Route('/comments/{comment}', 'comments.show')]
final class CommentShowPage extends CommentsPageLayout
{
    use HasRecordReader;
    use SendsRecordParts;

    #[Hidden, FromContainer(CommentRequest::class)]
    public CommentRequest $request;

    #[RecordReader(CommentRequest::class)]
    public LiveProp|RecordReaderData $reader;
}
