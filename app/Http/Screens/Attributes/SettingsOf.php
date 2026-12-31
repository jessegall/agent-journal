<?php

declare(strict_types=1);

namespace App\Http\Screens\Attributes;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Reflection\Reflector;
use Attribute;

/**
 * The domain whose section of the settings a panel opens beside, or whose settings a section added to the journal's own
 * ones holds.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class SettingsOf
{
    /**
     * @param  class-string<Domain>  $domain
     */
    public function __construct(public string $domain) {}

    /**
     * The domain the panel stands beside.
     *
     * @param  class-string  $panel
     * @return self
     */
    public static function of(string $panel): self
    {
        return Reflector::of($panel)->attribute(self::class);
    }
}
