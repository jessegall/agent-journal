<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Http\Dto\ListedService;
use App\Http\Support\ListedServiceReader;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Someone looks at a service that comes with the journal.
 */
#[Scoped]
final class ListedServiceRequest extends FormRequest
{
    /**
     * The service the address names; not found when it is not there for the user.
     */
    public function service(ListedServiceReader $services): ListedService
    {
        return once(fn (): ListedService => $services->find($this->recordId())
            ->getOrCall(static fn (): never => abort(404)));
    }

    /**
     * The key of the service in the address.
     */
    public function recordId(): string
    {
        return (string) $this->route('service');
    }

    /**
     * There is nothing to fill in.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
