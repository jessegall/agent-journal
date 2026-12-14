<?php

declare(strict_types=1);

namespace Tests\Fixtures\RequiredDomainUse\Domain\Zebras
{
    use App\Engine\Domains\DependencyDeclaration;
    use Tests\Fixtures\RequiredDomainUse\Domain\Fields\FieldsDomain;
    use Tests\Fixtures\RequiredDomainUse\Domain\Stables\StablesDomain;

    final class ZebrasDomain
    {
        public function dependencies(): DependencyDeclaration
        {
            return new DependencyDeclaration(
                required: [
                    FieldsDomain::class,
                    StablesDomain::class,
                ],
            );
        }
    }
}

namespace Tests\Fixtures\RequiredDomainUse\Domain\Zebras\Models
{
    use Tests\Fixtures\RequiredDomainUse\Domain\Fields\Models\Field;

    final class Zebra
    {
        public function __construct(public Field $field) {}
    }
}

namespace Tests\Fixtures\RequiredDomainUse\Domain\Zebras\Http\Pages
{
    use Tests\Fixtures\RequiredDomainUse\Domain\Stables\Http\Layouts\StallLayout;
    use Tests\Fixtures\RequiredDomainUse\Domain\Stables\Models\Stall;

    final class StallPage extends StallLayout
    {
        public function __construct(public Stall $stall) {}
    }
}

namespace Tests\Fixtures\RequiredDomainUse\Domain\Zebras\Http\Controllers
{
    use Tests\Fixtures\RequiredDomainUse\Domain\Zebras\Http\Pages\StallPage;

    final class StallController
    {
        public function __construct(public StallPage $page) {}
    }
}

namespace Tests\Fixtures\RequiredDomainUse\Domain\Zebras\States
{
    use Tests\Fixtures\RequiredDomainUse\Domain\Stables\StablesApi;

    final class GrazingState
    {
        public function __construct(public StablesApi $stables) {}
    }
}
