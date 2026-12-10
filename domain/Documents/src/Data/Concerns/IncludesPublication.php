<?php

declare(strict_types=1);

namespace Domain\Documents\Data\Concerns;

use App\Actors\ActorReference;
use App\Actors\Concerns\IncludesCreator;
use Domain\Documents\Dtos\PublicationText;
use Domain\Documents\Enums\AttentionStatus;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * @deprecated
 */
trait IncludesPublication
{
    use IncludesCreator;
    use IncludesPublicationText;

    #[Computed, Ulid]
    public string $id {
        get => $this->publication->id;
    }

    #[Computed]
    public string $number {
        get => $this->publication->number;
    }

    #[Computed]
    public AttentionStatus $attention {
        get => $this->publication->attention;
    }

    private ActorReference $creator {
        get => $this->publication->creator;
    }

    private PublicationText $publicationText {
        get => $this->publication->publicationText;
    }
}
