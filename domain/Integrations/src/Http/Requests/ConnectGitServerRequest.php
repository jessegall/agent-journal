<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\SignIns\Contracts\OutsideService;
use App\Http\Requests\Concerns\ReadsSignInAnswers;
use Domain\Integrations\Contracts\VersionControl;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * What someone filled in to connect an account at a server with Git repositories, and the service it is of.
 */
#[Scoped]
final class ConnectGitServerRequest extends IntegrationRequest
{
    use ReadsSignInAnswers;

    /**
     * The service the address names; not found for one that is not signed in to here.
     */
    public function service(): OutsideService&VersionControl
    {
        $services = $this->container->make(Journal::class)->extensions()->implementing(VersionControl::class)->make();
        $key = $this->route('service');

        foreach ($services as $service) {
            if ($service instanceof OutsideService && $service->key() === $key) {
                return $service;
            }
        }

        throw new NotFoundHttpException();
    }
}
