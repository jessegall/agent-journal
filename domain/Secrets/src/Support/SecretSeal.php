<?php

declare(strict_types=1);

namespace Domain\Secrets\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Secrets\Contracts\SecretStorage;
use Domain\Secrets\Data\SecretValueData;
use Domain\Secrets\Dto\SealedSecret;
use SensitiveParameter;

/**
 * Seals the value of a secret in the credentials container, so only its reference is kept here.
 */
final readonly class SecretSeal
{
    public function __construct(private SecretStorage $secrets) {}

    /**
     * The name with the reference of the sealed value, which belongs to the actor.
     */
    public function sealed(string $name, #[SensitiveParameter] SecretValueData $data, Actor $actor): SealedSecret
    {
        return new SealedSecret($name, $this->secrets->seal($data->value, SealedSecret::ownerOf($actor->actorId())));
    }
}
