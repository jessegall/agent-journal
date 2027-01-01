<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Support;

use App\Http\Contracts\SenderSource;
use Illuminate\Http\Request;
use Illuminate\Routing\UrlGenerator;
use Override;

/**
 * Knows an agent that sends a large file by the signature of the address it was given.
 */
final readonly class UploadSender implements SenderSource
{
    public function __construct(private UrlGenerator $urls) {}

    #[Override]
    public function knows(Request $request, string $address): bool
    {
        if (! str_starts_with($address, UploadSendLink::PATH)) {
            return false;
        }

        return $this->urls->hasValidSignature(Request::create($address), absolute: false);
    }
}
