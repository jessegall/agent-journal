<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\McpReadContinuation;
use Domain\Documents\Contracts\Attachments\AttachmentPager as AttachmentPagerContract;
use Domain\Documents\Exceptions\UploadExpired;
use Domain\Documents\Models\TextUpload;
use Domain\Documents\Resolvers\TextUploadResolver;
use Domain\Documents\Support\Mcp\PublicationChunker;

/**
 * @deprecated
 */
final readonly class AttachmentPager implements AttachmentPagerContract
{
    public const string TOOL = 'attachments_read';

    public function __construct(

        private ContinuationCodecContract $continuations,
        private PublicationChunker $chunks,

    ) {}

    public function attachment(string $id, string|null $continuation = null): ToolResult
    {
        $found = TextUploadResolver::option($id)->resolve();
        $upload = $found->filter(self::isReadable(...))->getOrThrow(UploadExpired::forUpload());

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

    private static function isReadable(TextUpload $upload): bool
    {
        return $upload->isReadable();
    }
}
