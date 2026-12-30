<?php

declare(strict_types=1);

namespace Domain\Integrations\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Some;
use App\Engine\Utils\ShownFileHeaderBuilder;
use Domain\Integrations\Dto\FoundIcon;
use Domain\Integrations\Enums\ImageType;
use Domain\Integrations\Events\ServiceIconKept;
use Domain\Integrations\Resources\ServiceIconResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * The icon of the services at a host, kept here so a page never loads it from the service itself. A host whose site
 * showed none is kept without one.
 *
 * @property string $id
 * @property string $host
 * @property ClearableOption<ImageType> $type
 * @property ClearableOption<string> $content
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $sought_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> settledFor(list<string> $hosts)
 * @method static \App\Engine\Domains\ModelQuery<static> shownFor(list<string> $hosts)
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
     * @column type \App\Engine\Options\ClearableOption<\Domain\Integrations\Enums\ImageType>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => ClearableOption::asCast(ImageType::class),
            'content' => ClearableOption::class,
            'sought_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The icon in the place of the one its host had; the same one when it did not change.
     */
    public static function keep(FoundIcon $found): self
    {
        $kept = self::query()->where('host', $found->host)->first();

        if ($kept !== null && $kept->content->isSameAs(new Some($found->content))) {
            $kept->noteSought();

            return $kept;
        }

        $kept?->delete();

        $icon = new self();

        $icon->fillFromData($found);

        $icon->noteSought();

        $icon->raise(new ServiceIconKept($icon->id, $icon->host));

        return $icon;
    }

    /**
     * Keeps that the site of the host showed no icon now; one it had stays.
     */
    public static function miss(string $host): self
    {
        $icon = self::query()->where('host', $host)->first() ?? new self();

        $icon->host = $host;

        $icon->noteSought();

        return $icon;
    }

    // ----------[ Mutations ]----------

    /**
     * Has every icon looked for again.
     */
    public static function seekAllAgain(): void
    {
        self::query()->toBase()->update(['sought_at' => null]);
    }

    /**
     * Keeps that its icon was looked for now.
     */
    public function noteSought(): void
    {
        $this->sought_at = now();

        $this->save();
    }

    // ----------[ Getters ]----------

    /**
     * The image itself.
     */
    public function image(): string
    {
        return (string) base64_decode((string) $this->content->getOrElse(null), true);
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
            ...ShownFileHeaderBuilder::of($this->type->get()->value),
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

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the icons of the hosts that need no look now: found within a month, or missed within a day.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $hosts
     */
    #[Scope]
    protected function settledFor(Builder $query, array $hosts): void
    {
        $query->whereIn('host', $hosts)->where(self::foundOrMissedLately(...));
    }

    /**
     * Limits the query to the icons there are for the hosts.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $hosts
     */
    #[Scope]
    protected function shownFor(Builder $query, array $hosts): void
    {
        $query->whereIn('host', $hosts)->whereNotNull('content');
    }

    /**
     * Narrows the icons to those found within a month or missed within a day.
     *
     * @param  Builder<self>  $either
     */
    private static function foundOrMissedLately(Builder $either): void
    {
        $either->where(self::foundLately(...))->orWhere('sought_at', '>=', now()->subDay());
    }

    /**
     * Narrows the icons to those found within a month.
     *
     * @param  Builder<self>  $found
     */
    private static function foundLately(Builder $found): void
    {
        $found->whereNotNull('content')->where('sought_at', '>=', now()->subMonth());
    }
}
