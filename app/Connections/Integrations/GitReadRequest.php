<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\GitReadRefused;
use App\Connections\Integrations\Enums\GitOperation;
use Illuminate\Http\Request;

/**
 * What a bridge asks of the journal, narrowed to a clone: a discovery GET for upload-pack or an upload-pack POST of a
 * bounded body. Only the Git-Protocol header travels on; cookies, redirects and any other header or query do not.
 */
final readonly class GitReadRequest
{
    public const int BODY_LIMIT = 8 * 1024 * 1024;

    private const string PROTOCOL = '#^version=[0-9]$#';

    private function __construct(public GitOperation $operation, public string $body, public string $protocol) {}

    public static function from(Request $request, string $operation): self
    {
        $read = match ($operation) {
            'info/refs' => self::discovery($request),
            'git-upload-pack' => self::uploadPack($request),
            default => throw GitReadRefused::operation($operation),
        };

        return $read;
    }

    private static function discovery(Request $request): self
    {
        if (! $request->isMethod('GET') || $request->query->all() !== ['service' => 'git-upload-pack']) {
            throw GitReadRefused::operation('this discovery');
        }

        return new self(GitOperation::Discovery, '', self::protocolOf($request));
    }

    private static function uploadPack(Request $request): self
    {
        if (! $request->isMethod('POST') || $request->query->all() !== []) {
            throw GitReadRefused::operation('this negotiation');
        }

        if ($request->header('Content-Type') !== 'application/x-git-upload-pack-request') {
            throw GitReadRefused::operation('this content type');
        }

        $body = $request->getContent();

        if (strlen($body) > self::BODY_LIMIT) {
            throw GitReadRefused::bodyTooLarge(self::BODY_LIMIT);
        }

        return new self(GitOperation::UploadPack, $body, self::protocolOf($request));
    }

    private static function protocolOf(Request $request): string
    {
        $protocol = (string) $request->header('Git-Protocol', '');

        if (preg_match(self::PROTOCOL, $protocol) === 1) {
            return $protocol;
        }

        return '';
    }
}
