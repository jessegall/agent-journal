<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DomainRegistry;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The request of a page about one domain of the journal, named by its key in the address.
 */
#[Scoped]
final class DomainRequest extends FormRequest
{
    /**
     * The name of the route value that holds the domain's key.
     */
    private const string PARAMETER = 'domain';

    /**
     * The key of the domain the address names, such as memory.
     */
    public function key(): string
    {
        return (string) $this->route(self::PARAMETER);
    }

    /**
     * The domain the address names, on or off; not found when the journal lists no such domain or another one disables it.
     */
    public function domain(): Domain
    {
        $domains = $this->container->make(DomainRegistry::class);

        return $domains->listedOf($this->key())
            ->filter($domains->isSwitchable(...))
            ->getOrThrow(new NotFoundHttpException());
    }

    /**
     * A page request has no input of its own to check.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
