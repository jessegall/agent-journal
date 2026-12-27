<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use App\Engine\DomainSwitches\Commands\UpdateDomainSwitch\UpdateDomainSwitchCommand;
use App\Engine\DomainSwitches\Data\UpdateDomainSwitchData;
use Domain\Plugins\Http\Support\ProjectPluginReviewReader;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsReviews;
use Inertia\Testing\AssertableInertia;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(ProjectPluginReviewReader::class)]
final class ProjectPluginReviewReaderTest extends PluginPageTestCase
{
    use SeedsReviews;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->useReviewableRun();
    }

    public function test_an_owner_approves_reviews_on_the_project_with_the_account_and_the_time_they_choose(): void
    {
        $review = $this->get($this->projectAddress())->inertiaProps('choice.review');

        $this->assertFalse($review['isAllowed']);
        $this->assertSame(['5', '15', '30'], array_column($review['times'], 'value'));

        $account = array_find($review['accounts'], static fn (array $account): bool => $account['label'] === 'Work');

        $this->assertSame(
            $this->account->provider->models()->everyday()->label(),
            array_column($account['models'], 'label', 'value')[$account['model']],
        );

        $this->assertContains($account['effort'], array_column($account['efforts'], 'value'));

        $this->post($review['href'], [
            'isAllowed' => true,
            'account' => $account['value'],
            'model' => $account['model'],
            'effort' => $account['effort'],
            'time' => '30',
        ])->assertRedirect();

        $this->get($this->projectAddress())->assertInertia(fn (AssertableInertia $page) => $page
            ->where('choice.review.isAllowed', true)
            ->where('choice.review.time', '30')
            ->etc());
    }

    #[TestWith(['chat'])]
    #[TestWith(['profiles'])]
    public function test_nothing_is_offered_while_a_domain_the_reviews_need_is_off(string $domain): void
    {
        $this->dispatch(new UpdateDomainSwitchCommand($domain, UpdateDomainSwitchData::new(false)));
        $this->restartDomains();

        $this->assertNull($this->get($this->projectAddress())->inertiaProps('choice.review'));
    }

    /**
     * The page of the plugin on the project.
     */
    private function projectAddress(): string
    {
        return route('plugins.projects.show', [$this->choice->pluginId, $this->choice->projectId]);
    }
}
