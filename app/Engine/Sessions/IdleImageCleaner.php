<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerSummary;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Drivers\AgentImageResolver;
use App\Engine\Drivers\Contracts\ProviderImageDescriber;
use App\Engine\Options\Some;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\ProgramImage;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\RequestException;

/**
 * Removes, once an hour, the agent images nothing used for a week: never one an agent may still start on, a session ran
 * on, a running domain needs or a container has, a stopped one included. When in doubt an image stays.
 */
final readonly class IdleImageCleaner
{
    /**
     * The idle days.
     */
    private const int IDLE_DAYS = 7;

    /**
     * The page size.
     */
    private const int PAGE_SIZE = 50;

    public function __construct(
        private DockerService $docker,
        private ProgramImageResolver $images,
        private AgentImageResolver $resolver,
        private ProviderImageDescriber $describer,
        private AccountProviderRegistry $providers,
    ) {}

    /**
     * Removes each idle image, the one made first at the front. One Docker refuses to remove is tried again an hour later.
     */
    public function __invoke(): void
    {
        $time = CarbonImmutable::now()->subDays(self::IDLE_DAYS);
        $currentKeys = $this->currentProviderKeys();
        $idle = ProgramImage::query()->idleSince($time)->withoutKeys($currentKeys);

        foreach ($idle->lazyById(self::PAGE_SIZE) as $image) {
            try {
                $this->images->removeUnless($image->asResource(), fn (): bool => $this->isNeeded($image, $time));
            } catch (RequestException $refusal) {
                report($refusal);
            }
        }
    }

    /**
     * Whether the image was used after the time after all, or anything still runs on it or may start on it.
     */
    private function isNeeded(ProgramImage $image, CarbonImmutable $time): bool
    {
        if (ProgramImage::query()->idleSince($time)->whereKey($image->id)->doesntExist()) {
            return true;
        }

        return $image->image_digest->filter($this->isDigestNeeded(...))->isDefined();
    }

    /**
     * Whether a container, a session, an open run or a running domain needs the bytes Docker holds under the digest.
     */
    private function isDigestNeeded(string $digest): bool
    {
        $isInContainer = array_any(
            $this->docker->containers(),
            static fn (ContainerSummary $container): bool => $container->imageId->isSameAs(new Some($digest)),
        );

        return $isInContainer
            || AgentSession::query()->onImage($digest)->exists()
            || DriverRun::query()->notEnded()->onImage($digest)->exists()
            || $this->resolver->protectedImages([$digest]) !== [];
    }

    /**
     * The key of the image each driver runs on now, which stays also when no agent started for a while.
     *
     * @return list<string>
     */
    private function currentProviderKeys(): array
    {
        return array_map($this->keyOf(...), $this->providers->all());
    }

    /**
     * The key of the provider's image as it would be built now.
     */
    private function keyOf(AccountProvider $provider): string
    {
        return $this->describer->definition($provider)->key;
    }
}
