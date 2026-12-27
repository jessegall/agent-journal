<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Utils\ShownFileHeaderBuilder;
use Domain\Integrations\Dto\FoundIcon;
use Domain\Integrations\Enums\ImageType;
use Domain\Integrations\Resources\ServiceIconResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Carbon;
use Override;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * The icon of the services at a host, kept here so a page never loads it from the service itself.
 *
 * @property string $id
 * @property string $host
 * @property ImageType $type
 * @property string $content
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('service_icons')]
final class ServiceIcon extends RootModel
{
    /**
     * How long a browser may keep it, in seconds: a year, as another icon has another address.
     */
    private const int BROWSER_SECONDS = 31_536_000;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return ['type' => ImageType::class];
    }

    // ----------[ Constructors ]----------

    /**
     * The icon in the place of the one its host had; the same one when it did not change.
     */
    public static function keep(FoundIcon $found): self
    {
        $kept = self::query()->where('host', $found->host)->lockForUpdate()->first();

        if ($kept?->content === $found->content) {
            return $kept;
        }

        $kept?->delete();

        $icon = new self();

        $icon->fillFromData($found);

        $icon->save();

        return $icon;
    }

    // ----------[ Getters ]----------

    /**
     * The image itself.
     */
    public function image(): string
    {
        return (string) base64_decode($this->content, true);
    }

    /**
     * What a browser is told with the image: its type, that it runs nothing, and that it may keep it.
     *
     * @return array<string, string>
     */
    public function headers(): array
    {
        $caching = [
            'private' => true,
            'max-age' => self::BROWSER_SECONDS,
            'immutable' => true,
        ];

        return [
            ...ShownFileHeaderBuilder::of($this->type->value),
            'Cache-Control' => HeaderUtils::toString($caching, ','),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ServiceIconResource
    {
        return ServiceIconResource::from($this);
    }
}
