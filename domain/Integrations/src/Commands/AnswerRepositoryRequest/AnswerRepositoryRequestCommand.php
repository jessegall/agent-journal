<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AnswerRepositoryRequest;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\AnswerRepositoryRequestData;
use Domain\Integrations\Models\RepositoryRequest;
use Domain\Integrations\Resources\RepositoryRequestResource;

/**
 * Answers whether the agents of a chat may reach the repositories somebody asked for.
 *
 * @extends IntegrationAccountCommand<RepositoryRequestResource>
 */
#[PageCommand]
#[Policy(RepositoryRequest::class, Authorize::Update)]
final readonly class AnswerRepositoryRequestCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(RepositoryRequest::class)]
        public string $requestId,
        public AnswerRepositoryRequestData $data,
    ) {}
}
