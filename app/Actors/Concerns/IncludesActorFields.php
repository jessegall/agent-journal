<?php

declare(strict_types=1);

namespace App\Actors\Concerns;

use App\Actors\ActorReference;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Contracts\BaseData;

/** @phpstan-require-implements BaseData */
trait IncludesActorFields
{
    #[Computed]
    public string $actorType {
        get => $this->actor->type;
    }

    #[Ulid]
    #[Computed]
    public string $actorId {
        get => $this->actor->id;
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        $type = $properties['actorType'] ?? null;
        $id = $properties['actorId'] ?? null;

        if (is_string($type) && is_string($id)) {
            $properties['actor'] = ActorReference::fromStored($type, $id);
        }

        unset($properties['actorType'], $properties['actorId']);

        return $properties;
    }
}
