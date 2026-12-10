<?php

declare(strict_types=1);

namespace Domain\Documents\Dtos;

use App\Bus\Support\Validation\ValidationOnRead;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Dto;

/**
 * An editor action on a document page as sent: for a save or close the token and the version the editor holds, the
 * title, abstract and text it saves, and the reason a recovery gives.
 *
 * @deprecated
 */
#[ValidationOnRead]
final class DraftEdit extends Dto
{
    public function __construct(
        #[Nullable]
        public readonly string $token = '',
        #[Nullable, Min(1)]
        public readonly int $version = 0,
        #[Nullable]
        public readonly string $title = '',
        #[Nullable]
        public readonly string $abstract = '',
        #[Nullable]
        public readonly string $body = '',
        #[Nullable]
        public readonly string $reason = '',
    ) {}

    /**
     * The draft this edit is about, of the document the route names.
     */
    public function target(string $documentReference): DraftTarget
    {
        return new DraftTarget($documentReference, $this->token, $this->version);
    }
}
