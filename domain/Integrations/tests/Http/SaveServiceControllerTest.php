<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Options\Some;
use Domain\Integrations\Http\Controllers\SaveServiceController;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SaveServiceController::class)]
final class SaveServiceControllerTest extends EngineTestCase
{
    use SeedsServices;

    public function test_the_ticked_actions_are_saved_under_the_name_and_the_rest_is_left_out(): void
    {
        $this->fakeSecrets();

        $this->actor();

        $draft = $this->weatherDraft($this->weatherSpecification());

        $this->drafts()->keep($draft);

        $this->post(route('integrations.services.save', $draft->id), [
            'name' => 'My weather',
            'chosen' => [
                'isAll' => true,
                'except' => ['createAlert'],
            ],
        ])->assertRedirect(route('integrations.show', $draft->accountId));

        $account = IntegrationAccount::query()->findOrFail($draft->accountId);

        $this->assertSame('My weather', $account->service_name);
        $this->assertSame(['forecast'], array_column($this->serviceOf($account)->definition->actions, 'key'));
        $this->assertTrue($account->secret_reference->isDefined());

        $this->assertStringNotContainsString(
            self::WEATHER_KEY,
            json_encode($account->getAttributes(), JSON_THROW_ON_ERROR),
        );
    }

    public function test_a_service_without_any_action_and_one_whose_draft_is_gone_are_refused(): void
    {
        $this->withExceptionHandling();

        $this->actor();

        $draft = $this->weatherDraft($this->weatherSpecification());

        $values = [
            'name' => 'My weather',
            'chosen' => ['isAll' => false],
        ];

        $this->drafts()->keep($draft);

        $this->post(route('integrations.services.save', $draft->id), $values)->assertSessionHasErrors();

        $this->travel(31)->minutes();

        $values['chosen'] = ['isAll' => true];

        $this->post(route('integrations.services.save', $draft->id), $values)->assertSessionHasErrors();

        $this->assertSame(0, IntegrationAccount::query()->count());
    }

    public function test_a_service_read_again_takes_the_position_of_what_its_account_offered(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $draft = $this->weatherDraft($this->weatherSpecification(), new Some($account));

        $this->drafts()->keep($draft);

        $this->post(route('integrations.services.save', $draft->id), [
            'name' => 'Weather again',
            'chosen' => ['isAll' => true],
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, IntegrationAccount::query()->count());
        $this->assertSame('Weather again', $account->fresh()->service_name);
    }
}
