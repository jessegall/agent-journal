<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Resolvers;

use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Comments\Http\Requests\CommentRequest;

/**
 * The comment the address names, as the reader beside the list shows it.
 *
 * @implements PageResolver<RecordReaderData>
 */
final readonly class CommentReaderResolver implements PageResolver
{
    private const string RECORD_LABEL = 'Record';

    private const string AUTHOR_LABEL = 'Author';

    public function __construct(private CommentRequest $request) {}

    /**
     * The comment's reader.
     */
    public function resolve(): RecordReaderData
    {
        $comment = $this->request->comment();

        return RecordReaderData::titled("Comment {$comment->number}")
            ->withField(self::RECORD_LABEL, $comment->record)
            ->withField(self::AUTHOR_LABEL, $comment->actor_id)
            ->withBody($comment->text);
    }
}
