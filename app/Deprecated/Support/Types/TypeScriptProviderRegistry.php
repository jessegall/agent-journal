<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Types;

use Illuminate\Container\Attributes\Singleton;
use Spatie\TypeScriptTransformer\TransformedProviders\TransformedProvider;

/**
 * The providers of TypeScript types no class declares, such as a wire written from a map. A domain registers its own
 * with add(), and the TypeScript configuration writes every one of them.
 *
 * @deprecated
 */
#[Singleton]
final class TypeScriptProviderRegistry
{
    /**
     * @var list<class-string<TransformedProvider>>
     */
    private array $providers = [];

    /**
     * @param  class-string<TransformedProvider>  $provider
     */
    public function add(string $provider): void
    {
        $this->providers[] = $provider;
    }

    /**
     * @return list<class-string<TransformedProvider>>
     */
    public function all(): array
    {
        return $this->providers;
    }
}
