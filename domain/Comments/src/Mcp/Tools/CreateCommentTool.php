<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Support\SafeMarkdown;
use App\Mcp\CommandTool;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Exceptions\CommentRefused;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\QuotedTextReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Policy(Comment::class, Authorize::Create)]
#[Name('comments_create')]
#[Description('comments.mcp.tools.create.description')]
final class CreateCommentTool extends CommandTool
{
    protected string $command = CreateCommentCommand::class;

    public function __construct(
        private readonly QuotedTextReader $texts,
        private readonly RecordTypeRegistry $records,
    ) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->description(__('comments.mcp.tools.create.text.description'))->required(),
            'record' => $schema->string()->description(__('comments.mcp.tools.create.record.description')),
            'parentComment' => $schema->string()
                ->description(__('comments.mcp.tools.create.parent_comment.description')),
            'quote' => $schema->string()->description(__('comments.mcp.tools.create.quote.description')),
        ];
    }

    /**
     * The answer to the comment it names, or a comment on the record with the quoted words as the text shows them.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        foreach (Option::fromValue($request->string('parentComment')->toString()) as $parent) {
            $comment = Comment::query()->findOrFail($this->records->idOf(Comment::class, $parent));
            $data = CreateCommentData::new($request->string('text')->toString(), $comment->record);

            return new CreateCommentCommand($data, new Some($comment->id));
        }

        return new CreateCommentCommand($this->quotedOnce(CreateCommentData::from($request)));
    }

    /**
     * The comment with the quoted words as the text shows them, once those stand there exactly once. A record that is
     * gone or closed is left to the command to refuse.
     */
    private function quotedOnce(CreateCommentData $data): CreateCommentData
    {
        foreach ($data->quote as $quote) {
            $shownQuote = SafeMarkdown::plainTextOf($quote);
            $record = RecordReference::fromText($data->record);

            foreach ($this->texts->countIn($record, $shownQuote) as $count) {
                self::assertQuotedOnce($count);
            }

            return $data->withQuote($shownQuote);
        }

        return $data;
    }

    /**
     * Refuses quoted words that are not in the text, or that stand there more than once.
     */
    private static function assertQuotedOnce(int $count): void
    {
        if ($count === 0) {
            throw CommentRefused::quoteNotFound();
        }

        if ($count > 1) {
            throw CommentRefused::quotedMoreThanOnce($count);
        }
    }
}
