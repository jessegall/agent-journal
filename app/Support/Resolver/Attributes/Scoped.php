<?php

declare(strict_types=1);

namespace App\Support\Resolver\Attributes;

use App\Support\Resolver\Contracts\Scope;
use Attribute;
use Illuminate\Database\Eloquent\Model;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The scopes a class's resolvers read inside: on the class, a model and its scopes for every resolver of that model,
 * #[Scoped(ProjectFolder::class, [ProjectTargetScope::class])]; on one parameter, the scopes that replace the class's,
 * #[Scoped([AuthenticatedActor::class])], or #[Scoped] for none.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
final readonly class Scoped
{
    /**
     * @param  class-string<Model> | list<Scope | class-string<Scope>>  $modelOrScopes
     * @param  list<Scope | class-string<Scope>>  $scopes  the model's scopes, when the first argument names the model
     */
    public function __construct(
        private string|array $modelOrScopes = [],
        private array $scopes = [],
    ) {}

    /**
     * The model the declaration scopes; none for a parameter's own declaration.
     *
     * @return Option<class-string<Model>>
     */
    public function model(): Option
    {
        if (is_array($this->modelOrScopes)) {
            return None::create();
        }

        return Some::create($this->modelOrScopes);
    }

    /**
     * @return list<Scope | class-string<Scope>>
     */
    public function scopes(): array
    {
        if (is_array($this->modelOrScopes)) {
            return $this->modelOrScopes;
        }

        return $this->scopes;
    }
}
