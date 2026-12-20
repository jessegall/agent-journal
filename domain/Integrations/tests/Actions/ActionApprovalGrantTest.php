<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Actions;

use Domain\Integrations\Actions\ActionApprovalGrant;
use Domain\Integrations\Actions\ReadActionsGrant;
use Domain\Integrations\Tests\Support\SeedsServices;
use Domain\Profiles\Models\Profile;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ActionApprovalGrant::class)]
final class ActionApprovalGrantTest extends EngineTestCase
{
    use SeedsServices;

    public function test_a_profile_offers_every_action_to_ask_for_and_only_reads_without_asking(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $forecast = $this->nameOf($account, 'forecast');
        $alert = $this->nameOf($account, 'createAlert');
        $profileId = $this->offer($this->newActor(), reads: [$forecast]);

        $this->get("/profiles/{$profileId}")->assertInertia(fn (AssertableInertia $page) => $page->where(
            'reader.menu.forms.0.fields',
            static function (Collection $fields) use ($forecast, $alert): bool {
                $named = $fields->keyBy('name');
                $prepared = array_column($named[ActionApprovalGrant::KEY]['options'], 'value');
                $reads = array_column($named[ReadActionsGrant::KEY]['options'], 'value');

                return $prepared === [$forecast, $alert]
                    && $reads === [$forecast]
                    && $named[ReadActionsGrant::KEY]['chosen'] === [$forecast]
                    && $named[ActionApprovalGrant::KEY]['chosen'] === [];
            },
        ));
    }

    public function test_the_form_of_a_profile_keeps_what_was_chosen_and_takes_nothing_else(): void
    {
        $this->fakeSecrets();

        $this->withExceptionHandling();

        $account = $this->weatherAccount($this->actor());
        $forecast = $this->nameOf($account, 'forecast');
        $alert = $this->nameOf($account, 'createAlert');
        $profileId = $this->offer($this->newActor());

        $form = [
            'name' => 'Reader',
            'driver' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Read the weather.',
            'canDispatchSubagents' => '0',
            'canDispatchNativeSubagents' => '0',
        ];

        $this->post(route('profiles.update', $profileId), [
            ...$form,
            ReadActionsGrant::KEY => [$alert],
        ])->assertSessionHasErrors();

        $this->post(route('profiles.update', $profileId), [
            ...$form,
            ReadActionsGrant::KEY => [$forecast],
        ])->assertSessionHasNoErrors();

        $grants = Profile::query()->findOrFail($profileId)->access->grants;

        $this->assertSame([ReadActionsGrant::KEY => [$forecast]], $grants);
    }
}
