<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Integrations\Data\IntegrationManifestData;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The service a token is connected to and, for an account that waits, that account; both from the address.
 */
final class IntegrationTokenRequest extends FormRequest
{
    /**
     * The service the address names; not found unless it is offered and connects with a token.
     */
    public function service(): IntegrationManifestData
    {
        $services = $this->container->make(IntegrationRegistry::class);

        return $services->find((string) $this->route('provider'))
            ->filterNot(static fn (IntegrationManifestData $service): bool => $service->offersProjects())
            ->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The waiting account of the service the address names; none for a new account, and not found when it is gone.
     *
     * @return Option<IntegrationAccount>
     */
    public function target(): Option
    {
        $accountId = $this->route('integration');

        if ($accountId === null) {
            return None::create();
        }

        $account = IntegrationAccount::query()->forProvider((string) $this->route('provider'))->findOrFail((string) $accountId);

        return new Some($account);
    }
}
