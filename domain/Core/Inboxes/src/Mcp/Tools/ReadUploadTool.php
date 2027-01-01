<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Some;
use App\Engine\States\OutsideWordsReader;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\UploadResource;
use Domain\Core\Inboxes\Support\UploadFetchLink;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Gives an agent a file given in one of its inboxes: a text file as text, an image or a sound as itself.
 */
#[Name('uploads_read')]
#[Policy(Inbox::class, Authorize::Read)]
#[UseWords('inboxes.mcp.tools.read_upload.done')]
#[SafeWithOutsiders(chatField: new Some('inbox'))]
#[Description('inboxes.mcp.tools.read_upload.description')]
final class ReadUploadTool extends JournalTool
{
    /**
     * What the MIME type of a sound starts with.
     */
    private const string AUDIO_MIME_PREFIX = 'audio/';

    public function __construct(private readonly UploadFetchLink $link, private readonly OutsideWordsReader $outside) {}

    /**
     * Gives the file of an inbox the agent may read.
     */
    public function handle(Request $request): Response
    {
        $inbox = Inbox::query()->whereKey($request->string('inbox')->toString())->option()
            ->filter($this->allows(...));

        foreach ($inbox as $found) {
            $upload = self::uploadOf($found, $request);

            if ($this->isClosed($upload)) {
                return Response::error(__('core.mcp.closed_words'));
            }

            return $this->contentOf($upload);
        }

        return Response::error(__('core.policy.unavailable'));
    }

    /**
     * Whether the file came with words from outside that are closed to the agent.
     */
    private function isClosed(UploadResource $upload): bool
    {
        return $this->outside->closedWriterOf($upload->actorId, $upload->inboxId)->isDefined();
    }

    /**
     * What the file holds, or how the agent opens one of another type with its shell.
     */
    private function contentOf(UploadResource $upload): Response
    {
        foreach ($upload->readableText() as $text) {
            return Response::text($text);
        }

        foreach ($upload->mediaContent() as $content) {
            return $this->mediaResponse($upload, $content);
        }

        if (! $upload->isStored()) {
            return Response::error(__('inboxes.mcp.tools.read_upload.gone'));
        }

        return Response::text($this->link->textFor($upload));
    }

    /**
     * The file of the inbox the arguments name.
     */
    private static function uploadOf(Inbox $inbox, Request $request): UploadResource
    {
        $uploadId = $request->string('upload')->toString();

        return $inbox->getUpload($uploadId)->asResource();
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.read_upload.inbox.description'))
                ->required(),
            'upload' => $schema->string()
                ->description(__('inboxes.mcp.tools.read_upload.upload.description'))
                ->required(),
        ];
    }

    /**
     * The image or the sound as the agent is given it.
     */
    private function mediaResponse(UploadResource $upload, string $content): Response
    {
        if (Str::startsWith($upload->mimeType, self::AUDIO_MIME_PREFIX)) {
            return Response::audio($content, $upload->mimeType);
        }

        return Response::image($content, $upload->mimeType);
    }
}
