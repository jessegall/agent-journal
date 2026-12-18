<?php

declare(strict_types=1);

namespace Domain\Profiles\Attributes;

use App\Engine\Options\Option;
use Attribute;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\GetsCast;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Writes each folder of a list one way: without empty parts and dots in it. An empty folder is left out, and one that starts at
 * the root of the machine keeps its slash, so the check of the list sees it.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class PlainFolders implements Cast, GetsCast
{
    /**
     * The attribute itself, which is the cast of the property.
     */
    #[Override]
    public function get(): Cast
    {
        return $this;
    }

    /**
     * The folders, each written one way.
     *
     * @param  DataProperty  $property
     * @param  mixed  $value
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<*>  $context
     * @return list<string>
     */
    #[Override]
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): array
    {
        return new Collection($value)->map(self::plainFolder(...))->filter()->values()->all();
    }

    /**
     * The folder without empty parts and dots on their own; empty for the project itself.
     */
    private static function plainFolder(string $folder): string
    {
        $text = trim($folder);
        $names = explode('/', $text);
        $segments = array_filter($names, self::isFolderName(...));
        $path = implode('/', $segments);

        if (str_starts_with($text, '/')) {
            return "/{$path}";
        }

        return $path;
    }

    /**
     * Whether a part of a folder names a folder, rather than being empty or a dot on its own.
     */
    private static function isFolderName(string $name): bool
    {
        return Option::fromValue($name)->isDefined() && $name !== '.';
    }
}
