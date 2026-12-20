<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Integrations\Commands\UpdateDescribedAccount\UpdateDescribedAccountCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;
use Throwable;

#[CommandTest(UpdateDescribedAccountCommand::class)]
final class UpdateDescribedAccountTest extends EngineTestCase
{
    use SeedsServices;

    public function test_an_action_that_stayed_the_same_keeps_its_name_and_a_changed_one_gets_a_new_one(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $forecast = $this->nameOf($account, 'forecast');
        $alert = $this->nameOf($account, 'createAlert');

        $this->replace($account, $this->draftWithChangedAlert($account));

        $this->assertSame($forecast, $this->nameOf($account->fresh(), 'forecast'));
        $this->assertNotSame($alert, $this->nameOf($account->fresh(), 'createAlert'));
    }

    public function test_an_action_that_changed_back_still_needs_to_be_chosen_again(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $alert = $this->nameOf($account, 'createAlert');

        $this->replace($account, $this->draftWithChangedAlert($account));

        $changed = $account->fresh();

        $this->replace($changed, $this->weatherDraft($this->weatherSpecification(), new Some($changed)));

        $this->assertNotSame($alert, $this->nameOf($account->fresh(), 'createAlert'));
    }

    public function test_the_sign_in_stays_when_none_is_given_and_never_goes_to_another_address(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $reference = $account->secret_reference->get();
        $draft = $this->weatherDraft($this->weatherSpecification(), new Some($account));

        $this->replace($account, $draft->keepingSignInOf($account->describedDefinition()));

        $this->assertSame($reference, $account->fresh()->secret_reference->get());

        $moved = $this->weatherDraft(
            $this->weatherSpecification(['servers' => [['url' => 'https://elsewhere.example']]]),
            new Some($account->fresh()),
        );

        $withoutSignIn = ServiceDraftData::from($moved->except('signIn')->all());

        $this->assertThrows(
            static fn () => $moved->keepingSignInOf($account->describedDefinition()),
            ServiceDraftRefused::class,
        );

        $this->assertThrows(fn () => $this->replace($account, $withoutSignIn), ServiceDraftRefused::class);
    }

    public function test_a_new_sign_in_erases_the_one_before(): void
    {
        $secrets = $this->fakeSecrets();
        $account = $this->weatherAccount($this->actor());
        $previous = $account->secret_reference->get();

        $this->replace($account, $this->weatherDraft($this->weatherSpecification(), new Some($account)));

        $this->assertFalse($secrets->holds($previous));
        $this->assertTrue($secrets->holds($account->fresh()->secret_reference->get()));
    }

    public function test_a_review_of_an_older_version_and_one_by_someone_else_change_nothing(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $old = $this->weatherDraft($this->weatherSpecification(), new Some($account));

        $this->replace($account, $old);

        $this->assertThrows(fn () => $this->replace($account, $old), IntegrationAccountRefused::class);

        $current = $this->weatherDraft($this->weatherSpecification(), new Some($account->fresh()));

        $this->assertThrows(
            fn () => $this->asActor($this->newActor(), fn () => $this->replace($account, $current)),
            Throwable::class,
        );
    }

    /**
     * The service with an alert that takes other values.
     */
    private function draftWithChangedAlert(IntegrationAccount $account): ServiceDraftData
    {
        $specification = json_decode($this->weatherSpecification(), true, flags: JSON_THROW_ON_ERROR);

        $specification['components']['schemas']['Alert']['properties']['level']['maximum'] = 9;

        return $this->weatherDraft(json_encode($specification, JSON_THROW_ON_ERROR), new Some($account));
    }

    /**
     * Saves everything the draft can do in the place of what the account offered.
     */
    private function replace(IntegrationAccount $account, ServiceDraftData $draft): void
    {
        $service = $draft->toService('Weather', ActionChoiceData::from(['isAll' => true]));

        $this->dispatch(new UpdateDescribedAccountCommand($account->id, $service));
    }
}
