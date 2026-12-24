<?php

declare(strict_types=1);

namespace Domain\Secrets\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Secrets\Contracts\SecretContract;
use Domain\Secrets\Models\Secret;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A secret as it is sent out, without its reference.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class SecretResource extends JournalResource implements CreatedNotice, SecretContract
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $name
     * @param  string  $reference  names the sealed value; it is never sent out
     * @param  Carbon  $replacedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly string $name,
        #[Hidden]
        public readonly string $reference,
        public readonly Carbon $replacedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
    ) {}

    /**
     * What stands in a message in place of the value.
     */
    public function token(): string
    {
        $reference = RecordReference::to(Secret::class, $this->id);

        return "[[{$reference->toText()}]]";
    }

    /**
     * What the user reads once the secret is saved.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('secrets.resource.created_notice', ['name' => $this->name]);
    }
}
