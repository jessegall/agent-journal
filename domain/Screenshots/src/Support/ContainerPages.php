<?php

declare(strict_types=1);

namespace Domain\Screenshots\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerSummary;
use App\Engine\Options\Some;
use Domain\Screenshots\Contracts\PageSource;
use Domain\Screenshots\Dto\Page;
use Domain\Screenshots\Exceptions\ScreenshotRefused;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Override;

/**
 * Gives an address as the agent's own container reaches it.
 */
final readonly class ContainerPages implements PageSource
{
    public function __construct(private DockerService $docker, private ContainerOwner $owner) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fields(JsonSchema $schema): array
    {
        return ['address' => $schema->string()->description(__('screenshots.mcp.tools.create.address.description'))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pagesOf(Actor $actor, Request $request): array
    {
        if (! $request->filled('address')) {
            return [];
        }

        $content = $request->string('address')->toString();

        if (! Str::isUrl($content, ['http', 'https'])) {
            throw ScreenshotRefused::noWebAddress();
        }

        return [new Page('page', $content, networkOf: new Some($this->containerOf($actor)))];
    }

    /**
     * The running container of the agent, or of the one whose run it works in; refused when there is none.
     */
    private function containerOf(Actor $actor): string
    {
        $actorId = $this->owner->idOf($actor);

        // A container with a purpose serves the agent, such as its own Docker; the agent runs in the one without.
        $own = array_find($this->docker->containers(), static fn (ContainerSummary $container): bool => $container
            ->isRunning()
            && $container->purpose()->isEmpty()
            && $container->actorId()->getOrElse(null) === $actorId);

        if ($own === null) {
            throw ScreenshotRefused::noContainer();
        }

        return $own->id;
    }
}
