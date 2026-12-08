<?php

declare(strict_types=1);

namespace Domain\Documents\Repositories\Support;

use Domain\Documents\Resolvers\SealedUploadResolver;
use Domain\Documents\Exceptions\UploadExpired;
use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\McpReadContinuation;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Contracts\Attachments\AttachmentReader as AttachmentReaderContract;
use Domain\Documents\Support\Mcp\PublicationChunker;

final readonly class AttachmentReader implements AttachmentReaderContract
{
    public const string TOOL = 'attachments_read';

    public function __construct(

        // ----------[ Dependencies ]----------

        private ContinuationCodecContract $continuations,
        private PublicationChunker $chunks,

    ) {}

    public function attachment(string $id, string|null $continuation = null): ToolResult
    {
        $expired = UploadExpired::forUpload();
        $upload = SealedUploadResolver::withId($id)->resolve()->getOrThrow($expired);

        $position = $this->position($continuation, $id);

        return $this->chunks->page($upload->body, $position, 'attachment_id', ['attachment_id' => $id]);
    }

    private function position(string|null $continuation, string $id): McpReadContinuation
    {
        if ($continuation === null) {
            return new McpReadContinuation(self::TOOL, $id, [], 1);
        }

        return $this->continuations->open($continuation, self::TOOL, $id);
    }
}
