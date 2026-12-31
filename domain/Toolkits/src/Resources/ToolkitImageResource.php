<?php

declare(strict_types=1);

namespace Domain\Toolkits\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Http\Pages\Contracts\CreatedAddress;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Toolkits\Contracts\ToolkitImageContract;
use Domain\Toolkits\Enums\ImageStatus;
use Domain\Toolkits\Models\ToolkitImageChoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * An image as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class ToolkitImageResource extends JournalResource implements CreatedAddress, CreatedNotice, ToolkitImageContract
{
    /**
     * @param  string  $id
     * @param  Option<string>  $programActorId
     * @param  string  $name
     * @param  list<string>  $toolkits
     * @param  ImageStatus  $status
     * @param  int  $version
     * @param  list<string>  $buildPins
     * @param  Option<string>  $buildDigest
     * @param  list<string>  $livePins
     * @param  list<string>  $liveKeys
     * @param  Option<string>  $liveDigest
     * @param  Option<string>  $builtAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $testDigest
     * @param  Option<string>  $testToolkit
     * @param  Option<string>  $programKey
     * @param  Option<string>  $programDriver
     * @param  Option<string>  $programAllowedBy
     * @param  bool  $isProgramAwaited
     * @param  Option<Collection<int, ToolkitImageChoiceResource>>  $choices
     */
    public function __construct(
        public readonly string $id,
        public readonly Option $programActorId,
        public readonly string $name,
        public readonly array $toolkits,
        public readonly ImageStatus $status,
        public readonly int $version,
        public readonly array $buildPins,
        public readonly Option $buildDigest,
        public readonly array $livePins,
        public readonly array $liveKeys,
        public readonly Option $liveDigest,
        public readonly Option $builtAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $testDigest,
        public readonly Option $testToolkit,
        public readonly Option $programKey,
        public readonly Option $programDriver,
        public readonly Option $programAllowedBy,
        public readonly bool $isProgramAwaited,
        #[RelatedResourceOf(ToolkitImageChoice::class)]
        public readonly Option $choices,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('toolkits.resource.image_created', ['name' => $this->name]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createdAddress(): string
    {
        return route('toolkits.images.show', $this->id);
    }
}
