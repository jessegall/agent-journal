<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Concerns;

use App\Deprecated\Actors\ActorReference;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Contracts\BaseData;

/** @phpstan-require-implements BaseData 
 * @deprecated
 */
trait IncludesAuthorFields
{
    #[Computed]
    public string $authorType {
        get => $this->author->type;
    }

    #[Ulid]
    #[Computed]
    public string $authorId {
        get => $this->author->id;
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        $type = $properties['authorType'] ?? null;
        $id = $properties['authorId'] ?? null;

        $reference = ActorReference::fromStoredFields($type, $id);

        if ($reference !== null) {
            $properties['author'] = $reference;
        }

        unset($properties['authorType'], $properties['authorId']);

        return $properties;
    }
}
