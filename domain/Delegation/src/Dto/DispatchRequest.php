<?php

declare(strict_types=1);

namespace Domain\Delegation\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Domains\ValuesDigest;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Enums\DispatchPlace;

/**
 * The digests that recognise a repeat dispatch and detect a change of inputs under the same key.
 */
final class DispatchRequest extends JournalDto
{
    /**
     * @param  string  $requestDigest  the digest of the dispatch key in its scope
     * @param  string  $inputDigest  the digest of the profile, name, work, mode and task, and of the image, provider, model
     *                               and effort the parent chose, and of Docker when it asked for that
     */
    public function __construct(
        public readonly string $requestDigest,
        public readonly string $inputDigest,
    ) {}

    /**
     * The request the parent's run made for a child agent on the profile.
     *
     * @param  RunOrigin  $origin
     * @param  string  $profileId
     * @param  DispatchAgentData  $data
     * @return self
     */
    public static function of(RunOrigin $origin, string $profileId, DispatchAgentData $data): self
    {
        $inputDigest = self::inputsOf($profileId, $data);
        $token = self::tokenOf($data->key(), $inputDigest);

        return new self(ValuesDigest::of([$origin->subject, $token]), $inputDigest);
    }

    /**
     * A named dispatch keeps its key under the parent across changes of run and subject.
     */
    public static function forParent(string $profileId, DispatchAgentData $data): self
    {
        $key = $data->key()->get();
        $inputDigest = self::inputsOf($profileId, $data);

        return new self(ValuesDigest::of(['named-parent', $key]), $inputDigest);
    }

    /**
     * The digest of the work and every choice that changes how it is dispatched.
     */
    private static function inputsOf(string $profileId, DispatchAgentData $data): string
    {
        return ValuesDigest::of([
            $profileId,
            $data->role,
            $data->work,
            $data->modeKey(),
            ...$data->taskName(),
            ...$data->imageChoice()->map(static fn (string $image): array => ['image' => $image]),
            ...$data->providerChoice()->map(static fn (string $provider): array => ['provider' => $provider]),
            ...$data->modelChoice()->map(static fn (string $model): array => ['model' => $model]),
            ...$data->effortChoice()->map(static fn (string $effort): array => ['effort' => $effort]),
            ...$data->machineChoice()->map(static fn (string $machine): array => ['machine' => $machine]),
            ...$data->commitChoice()->map(static fn (string $commit): array => ['commit' => $commit]),
            ...$data->projectChoice()->map(static fn (string $project): array => ['project' => $project]),
            ...Option::when(
                $data->startsIn === DispatchPlace::Docker,
                static fn (): array => ['startsIn' => DispatchPlace::Docker->value],
            ),
        ]);
    }

    /**
     * What names the request in its subject: the key the parent gave, or the values of the request.
     *
     * @param  Option<string>  $key
     * @param  string  $inputDigest
     * @return array{string, string}
     */
    private static function tokenOf(Option $key, string $inputDigest): array
    {
        foreach ($key as $text) {
            return ['key', $text];
        }

        return ['inputs', $inputDigest];
    }
}
