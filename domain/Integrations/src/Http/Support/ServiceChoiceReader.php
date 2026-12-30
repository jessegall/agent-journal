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
     * GitHub, GitLab, any other Git server, Sentry, and a service of one's own.
     *
     * @return list<ServiceChoice>
     */
    public function all(): array
    {
        $choices = [
            ServiceChoice::ofService($this->services->github()),
            ServiceChoice::ofGitlab(),
            ServiceChoice::ofGitServer(),
            ServiceChoice::ofSentry(),
        ];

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
        return Option::fromValue(array_find($this->all(), self::isCalled(?, $name)));
    }

    /**
     * Whether the service goes by the name, in any capitals.
     */
    private static function isCalled(ServiceChoice $choice, string $name): bool
    {
        return mb_strtolower($choice->name) === mb_strtolower($name);
    }
}
