<?php

declare(strict_types=1);

namespace Domain\BoxOrg;

use App\Engine\Domains\Attributes\Registers;

/**
 * Box Org: the boxes of each team.
 */
#[Registers(models: ['box-org-team' => BoxOrgDomain::class])]
final class BoxOrgDomain
{
    public function title(): string
    {
        return __('box_org.title');
    }

    public function icons(): array
    {
        return ['box-org:box', "box_org.{$this->title()}", 'box_orgs'];
    }

    public function boxOrgTeams(): string
    {
        return 'box_org_teams';
    }
}
