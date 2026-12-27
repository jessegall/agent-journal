<?php

declare(strict_types=1);

namespace Domain\Delegation\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Delegation\Data\DispatchAgentData;

/**
 * What recognises a dispatch when a parent sends it again: the same key, or the same values without one, in the same
 * subject.
 */
final class DispatchRequest extends JournalDto
{
    /**
     * @param  string  $subject  what the parent was working on when it asked
     * @param  string  $requestDigest  the digest of the subject with the key, or with the values when no key was given
     * @param  string  $inputDigest  the digest of the profile, name, work, mode and task, and of the image, provider, model
     *                               and effort the parent chose
     */
    public function __construct(
        public readonly string $subject,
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
        $inputDigest = self::digestOf([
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
        ]);

        $token = self::tokenOf($data->key(), $inputDigest);

        return new self($origin->subject, self::digestOf([$origin->subject, $token]), $inputDigest);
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

    /**
     * The digest of the values.
     *
     * @param  list<mixed>  $values
     * @return string
     */
    private static function digestOf(array $values): string
    {
        $text = json_encode($values, JSON_THROW_ON_ERROR);

        return hash('sha256', $text);
    }
}
