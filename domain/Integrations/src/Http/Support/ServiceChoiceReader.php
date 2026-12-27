<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Engine\Options\Option;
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
     * The services that come with the journal, GitLab, any other Git server, Sentry, and a service of one's own.
     *
     * @return list<ServiceChoice>
     */
    public function all(): array
    {
        $choices = array_map(ServiceChoice::ofService(...), $this->services->all());

        $choices[] = ServiceChoice::ofGitlab();
        $choices[] = ServiceChoice::ofGitServer();
        $choices[] = ServiceChoice::ofSentry();

        foreach (IntegrationSource::cases() as $source) {
            $choices[] = ServiceChoice::ofSource($source);
        }

        return $choices;
    }

    /**
     * The service with the name, in any capitals.
     *
     * @param  string  $name
     * @return Option<ServiceChoice>
     */
    public function named(string $name): Option
    {
        $isNamed = static fn (ServiceChoice $choice): bool => mb_strtolower($choice->name) === mb_strtolower($name);

        return Option::fromValue(array_find($this->all(), $isNamed));
    }
}
