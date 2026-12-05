<?php

declare(strict_types=1);

namespace Tests\Fixtures\Reflection;

use Tests\Fixtures\Reflection\Attributes\MemberMarker;

/**
 * A subclass that inherits one marked method and overrides another.
 */
final class MemberPackageChild extends MemberPackage
{
    #[MemberMarker('child')]
    public function overridden(): void {}
}
