<?php

declare(strict_types=1);

namespace App\Engine\Actors\Models;

use App\Engine\Actors\Contracts;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Actors\Resources\ActorResource;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * Someone who acts, named by its id: what a user and an agent both are.
 *
 * @property string $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $name
 *
 * @method static \App\Engine\Domains\ModelQuery<static> mentionedIn(string $text)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> users()
 *
 * @mixin \Eloquent
 */
#[Table('actors')]
final class Actor extends RootModel implements Contracts\Actor
{
    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = ['name' => Option::NONE];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['name' => ClearableOption::class];
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function actorId(): string
    {
        return (string) $this->getKey();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function name(): string
    {
        return $this->name->getOrElse(__('core.actors.actor.unnamed'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ActorResource
    {
        return ActorResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the actors whose name stands in the text after an at sign.
     *
     * @param  Builder<self>  $query
     * @param  string  $text
     */
    #[Scope]
    protected function mentionedIn(Builder $query, string $text): void
    {
        $query->whereNotNull('name')->whereRaw("strpos(?, '@' || lower(name)) > 0", [mb_strtolower($text)]);
    }

    /**
     * Limits the query to the actors that are users.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function users(Builder $query): void
    {
        $query->whereIn('id', Container::getInstance()->make(UserReader::class)->ids());
    }
}
