<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use Domain\Integrations\Dto\ServiceChoice;
use Domain\Integrations\Enums\IntegrationSource;
use Domain\Integrations\IntegrationRegistry;

/**
 * Reads all a user can connect, in the order in which it is offered.
 */
final readonly class ServiceChoiceReader
{
    public function __construct(private IntegrationRegistry $services) {}

    /**
     * The services that come with the journal, GitLab, any other Git server, and a service of one's own.
     *
     * @return list<ServiceChoice>
     */
    public function all(): array
    {
        $choices = array_map(ServiceChoice::ofService(...), $this->services->all());

        $choices[] = ServiceChoice::ofGitlab();
        $choices[] = ServiceChoice::ofGitServer();

        foreach (IntegrationSource::cases() as $source) {
            $choices[] = ServiceChoice::ofSource($source);
        }

        return $choices;
    }
}
