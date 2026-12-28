<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use Carbon\CarbonImmutable;
use Domain\Core\Inboxes\Models\Upload;
use Domain\Core\Inboxes\Resources\UploadResource;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Str;

/**
 * Writes how an agent opens a file with its shell when no tool can show it.
 */
final readonly class UploadFetchLink
{
    public const string ROUTE = 'uploads.fetch';

    /**
     * How long the address of a file can be used.
     */
    private const int MINUTES = 10;

    /**
     * The part of the ending of a file's name that is safe in a shell line.
     */
    private const string SAFE_EXTENSION = '/^[a-z0-9]{1,10}/';

    public function __construct(private UrlGenerator $urls) {}

    /**
     * What the file is, where it lies on the server, and the line that fetches it on any other machine.
     */
    public function textFor(UploadResource $upload): string
    {
        return __('inboxes.mcp.tools.read_upload.fetch', [
            'mime_type' => $upload->mimeType,
            'size' => $upload->size,
            'digest' => Upload::disk()->checksum($upload->storedPath, ['checksum_algo' => 'sha256']),
            'path' => $upload->containerPath(),
            'file' => self::fileNameOf($upload),
            'address' => $this->addressOf($upload),
            'minutes' => self::MINUTES,
        ]);
    }

    /**
     * The signed address of the file, on the host the agent reaches the journal at.
     */
    private function addressOf(UploadResource $upload): string
    {
        $end = CarbonImmutable::now()->addMinutes(self::MINUTES);

        // Signed without the host, as a proxy may pass the journal another one than the agent uses.
        return $this->urls->to(
            $this->urls->temporarySignedRoute(self::ROUTE, $end, ['upload' => $upload->id], absolute: false),
        );
    }

    /**
     * A name for the file in a shell line: the one a user gave it could hold a command.
     */
    private static function fileNameOf(UploadResource $upload): string
    {
        $extension = Str::match(self::SAFE_EXTENSION, $upload->extension());

        return rtrim("upload-{$upload->id}.{$extension}", '.');
    }
}
