<?php

declare(strict_types=1);

namespace Tests\Fixtures\RequiredDomainUse\Domain\Ponies
{
    use App\Engine\Domains\DependencyDeclaration;
    use Tests\Fixtures\RequiredDomainUse\Domain\Barns\BarnsDomain;
    use Tests\Fixtures\RequiredDomainUse\Domain\Mills\MillsDomain;

    final class PoniesDomain
    {
        public function dependencies(): DependencyDeclaration
        {
            return new DependencyDeclaration(
                required: [
                    BarnsDomain::class,
                    MillsDomain::class,
                ],
            );
        }
    }
}

namespace Tests\Fixtures\RequiredDomainUse\Domain\Ponies\Models
{
    final class Pony
    {
        public string $name = '';
    }
}

namespace Tests\Fixtures\RequiredDomainUse\Domain\Ponies\Notices
{
    use Tests\Fixtures\RequiredDomainUse\Domain\Barns\BarnsApi;
    use Tests\Fixtures\RequiredDomainUse\Domain\Mills\MillsApi;

    final class StableNotice
    {
        public function __construct(public BarnsApi $barns) {}
    }

    final class GrainNotice
    {
        public function __construct(public MillsApi $mills) {}
    }
}

namespace Tests\Fixtures\RequiredDomainUse\Domain\Ponies\States
{
    use App\Engine\States\Attributes\State;
    use Tests\Fixtures\RequiredDomainUse\Domain\Ponies\Notices\GrainNotice;
    use Tests\Fixtures\RequiredDomainUse\Domain\Ponies\Notices\StableNotice;

    final class TrottingState
    {
        public function __construct(public StableNotice $notice) {}
    }

    #[State(Pony::class, 'ponies.root', isRoot: true)]
    final class PonyRootState
    {
        public function __construct(public GrainNotice $notice) {}
    }
}
