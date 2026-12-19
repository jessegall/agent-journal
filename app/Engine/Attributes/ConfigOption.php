<?php

declare(strict_types=1);

namespace App\Engine\Attributes;

use App\Engine\Options\Option;
use Attribute;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;

/**
 * Gives a constructor the value of a setting that may be missing.
 */
#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class ConfigOption implements ContextualAttribute
{
    public function __construct(public string $key) {}

    /**
     * The value of the setting; none for a setting without one.
     *
     * @param  self  $attribute
     * @param  Container  $container
     * @return Option<mixed>
     */
    public static function resolve(self $attribute, Container $container): Option
    {
        return Option::fromValue($container->make(Repository::class)->get($attribute->key));
    }
}
