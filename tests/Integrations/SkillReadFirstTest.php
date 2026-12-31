<?php

declare(strict_types=1);

namespace Tests\Integrations;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Http\SkillReadFirstSource;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Tests\Support\SeedsServices;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\SkillsDomain;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SkillReadFirstSource::class)]
#[RequiresOptionalDomain(SkillsDomain::class)]
#[RequiresOptionalDomain(IntegrationsDomain::class)]
final class SkillReadFirstTest extends EngineTestCase
{
    use SeedsServices;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->fakeSecrets();
    }

    public function test_the_page_of_an_account_lists_the_skill_once_with_the_row_that_holds_it(): void
    {
        $user = $this->actor();
        $account = $this->weatherAccount($user);
        $data = CreateSkillData::new(name: 'weather', description: 'Read first.', body: '# Text');

        $rows = [[
            'key' => 'integration.before',
            'account' => $account->id,
            'action' => 'createAlert',
        ]];

        $this->dispatch(new WriteShippedSkillCommand(ShippedSkillData::new('weather', $data, $rows)));

        $this->actingAs($user);

        $this->get(route('integrations.show', $account->id))->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('skills.account', $account->id)
            ->where('skills.skills.0.name', 'weather')
            ->where('skills.skills.0.pairings.0.action', 'Create an alert'));
    }
}
