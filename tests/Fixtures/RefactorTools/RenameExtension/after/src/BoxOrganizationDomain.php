<?php

declare(strict_types=1);

namespace Domain\BoxOrganization;

use App\Engine\Domains\Attributes\Registers;

/**
 * Box Organization: the boxes of each team.
 */
#[Registers(models: ['box-organization-team' => BoxOrganizationDomain::class])]
final class BoxOrganizationDomain
{
    public function title(): string
    {
        return __('box_organization.title');
    }

    public function icons(): array
    {
        return ['box-organization:box', "box_organization.{$this->title()}", 'box_orgs'];
    }

    public function boxOrgTeams(): string
    {
        return 'box_organization_teams';
    }
}
