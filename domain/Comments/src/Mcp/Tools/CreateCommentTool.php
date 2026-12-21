<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Engine\Records\RecordReference;
use App\Mcp\CommandTool;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Exceptions\CommentRefused;
use Domain\Comments\Support\QuotedTextReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('comments_create')]
#[Description('comments.mcp.tools.create.description')]
final class CreateCommentTool extends CommandTool
{
    protected string $command = CreateCommentCommand::class;

    public function __construct(private readonly QuotedTextReader $texts) {}

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->description(__('comments.mcp.tools.create.text.description'))->required(),
            'record' => $schema->string()->description(__('comments.mcp.tools.create.record.description'))->required(),
            'quote' => $schema->string()->description(__('comments.mcp.tools.create.quote.description')),
        ];
    }

    /**
     * The command with the quoted words as the text shows them, once those stand there only once.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $data = CreateCommentData::from($request);

        foreach ($data->quote as $quote) {
            $shownQuote = QuotedTextReader::plainTextOf($quote);
            $count = $this->texts->countIn(RecordReference::fromText($data->record), $shownQuote);

            if ($count > 1) {
                throw CommentRefused::quotedMoreThanOnce($count);
            }

            return new CreateCommentCommand($data->withQuote($shownQuote));
        }

        return new CreateCommentCommand($data);
    }
}
