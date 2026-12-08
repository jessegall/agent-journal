<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Contracts\TextFieldPager as TextFieldPagerContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\McpReadContinuation;
use App\Mcp\Support\ToolArgumentSet;
use App\Agents\Enums\AccessType;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Dtos\RetainedDraftAddress;
use Domain\Documents\Dtos\RetainedDraftView;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\RetainedDraft;
use Domain\Documents\Resolvers\DocumentResolver;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use PhpOption\None;
use PhpOption\Option;

#[IsReadOnly]
#[Name('retained_drafts_read')]
#[Description('Read a private saved draft and why it was kept.')]
final class ReadRetainedDraftTool extends PublicationReadTool
{
    public function __construct(
        private readonly ContinuationCodecContract $continuations,
        private readonly TextFieldPagerContract $fields,
        private readonly Gate $gate,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'document_id' => $this->recordIdArgument($schema),
            'draft_id' => $this->recordIdArgument($schema),
            'continuation' => $schema->string(),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        $id = $arguments->ulid('draft_id');
        $address = new RetainedDraftAddress($arguments->ulid('document_id'), $id);
        $draft = $this->readableDraft($address)->getOrThrow(DraftMissing::unavailable());

        $text = [
            'body' => $draft->body,
            'reason' => $draft->reason,
        ];

        $cursor = $arguments->continuation();

        $position = $this->position($cursor, $id, $text);

        $summary = [
            'draft_id' => $id,
            'document_id' => $draft->documentId,
            'base_revision' => $draft->baseRevision,
        ];

        return $this->fields->page($summary, $text, $position, 'draft_id');
    }

    /**
     * @param  array{body: string, reason: string}  $text
     */
    private function position(string|null $cursor, string $id, array $text): McpReadContinuation
    {
        if ($cursor === null) {
            $firstContinuation = new McpReadContinuation($this->name(), $id, [], 1);

            return $this->fields->start($firstContinuation, $text);
        }

        return $this->continuations->open($cursor, $this->name(), $id);
    }

    /**
     * The retained draft as recovery reads it, when the caller may recover it; none when there is no such draft or the
     * caller may not.
     *
     * @return Option<RetainedDraftView>
     */
    private function readableDraft(RetainedDraftAddress $address): Option
    {
        $isAllowed = $this->gate->allows(AccessType::RecoverDrafts->ability(), [Document::class, $address]);

        if (! $isAllowed) {
            return None::create();
        }

        $document = DocumentResolver::one($address->documentId)->resolve();

        return $document->retainedDraftOf($address->draftId)->map(self::viewOf(...));
    }

    private static function viewOf(RetainedDraft $draft): RetainedDraftView
    {
        return $draft->view;
    }
}
