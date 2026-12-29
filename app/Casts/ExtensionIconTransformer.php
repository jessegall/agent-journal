<?php

declare(strict_types=1);

namespace App\Casts;

use App\Engine\Data\ExtensionIcon;
use App\Engine\Domains\DomainFolder;
use App\Engine\Domains\DomainRegistry;
use App\Enums\Icon;
use Illuminate\Container\Container;
use Illuminate\Support\Str;
use Override;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Transformation\TransformationContext;
use Spatie\LaravelData\Transformers\Transformer;

/**
 * Gives the name of an extension's icon for output, or the icon of a record when no domain of that extension runs.
 */
final readonly class ExtensionIconTransformer implements Transformer
{
    /**
     * The name the page draws.
     */
    #[Override]
    public function transform(DataProperty $property, mixed $value, TransformationContext $context): string
    {
        /**
         * @var ExtensionIcon $value
         */
        $owner = Str::studly(Str::before($value->name, ':'));
        $domains = Container::getInstance()->make(DomainRegistry::class)->domains();
        $isRunning = array_any(
            $domains,
            static fn (object $domain): bool => DomainFolder::extensionNameOf($domain::class) === $owner,
        );

        if ($isRunning) {
            return $value->name;
        }

        return Icon::Records->value;
    }
}
