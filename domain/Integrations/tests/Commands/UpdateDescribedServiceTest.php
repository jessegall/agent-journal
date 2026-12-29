<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Options\Some;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Commands\UpdateDescribedService\UpdateDescribedServiceCommand;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Tests\Support\SeedsServices;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Throwable;

#[TestSubject(UpdateDescribedServiceCommand::class)]
final class UpdateDescribedServiceTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsServices;

    public function test_an_action_that_stayed_the_same_keeps_its_name_and_a_changed_one_gets_a_new_one(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $forecast = $this->nameOf($account, 'forecast');
        $alert = $this->nameOf($account, 'createAlert');

        $this->replaceService($account, $this->draftWithChangedAlert($account));

        $this->assertSame($forecast, $this->nameOf($account->fresh(), 'forecast'));
        $this->assertNotSame($alert, $this->nameOf($account->fresh(), 'createAlert'));
    }

    public function test_an_action_that_changed_back_still_needs_to_be_chosen_again(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $alert = $this->nameOf($account, 'createAlert');

        $this->replaceService($account, $this->draftWithChangedAlert($account));

        $changed = $account->fresh();

        $this->replaceService($changed, $this->weatherDraft($this->weatherSpecification(), new Some($changed)));

        $this->assertNotSame($alert, $this->nameOf($account->fresh(), 'createAlert'));
    }

    public function test_the_sign_in_stays_when_none_is_given_and_never_goes_to_another_address(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $reference = $account->secret_reference->get();
        $draft = $this->weatherDraft($this->weatherSpecification(), new Some($account));

        $this->replaceService($account, $draft->keepingSignInOf($this->serviceOf($account)->definition));

        $this->assertSame($reference, $account->fresh()->secret_reference->get());

        $moved = $this->weatherDraft(
            $this->weatherSpecification(['servers' => [['url' => 'https://elsewhere.example']]]),
            new Some($account->fresh()),
        );

        $withoutSignIn = ServiceDraftData::from($moved->except('signIn')->all());

        $this->assertThrows(
            fn () => $moved->keepingSignInOf($this->serviceOf($account)->definition),
            ServiceDraftRefused::class,
        );

        $this->assertThrows(fn () => $this->replaceService($account, $withoutSignIn), ServiceDraftRefused::class);
    }

    public function test_a_new_sign_in_erases_the_one_before(): void
    {
        $secrets = $this->fakeSecrets();
        $account = $this->weatherAccount($this->actor());
        $previous = $account->secret_reference->get();

        $this->replaceService($account, $this->weatherDraft($this->weatherSpecification(), new Some($account)));

        $this->assertFalse($secrets->holds($previous));
        $this->assertTrue($secrets->holds($account->fresh()->secret_reference->get()));
    }

    public function test_a_review_of_an_older_version_and_one_by_someone_else_change_nothing(): void
    {
        $this->fakeSecrets();

        $account = $this->weatherAccount($this->actor());
        $old = $this->weatherDraft($this->weatherSpecification(), new Some($account));

        $this->replaceService($account, $old);

        $this->assertThrows(fn () => $this->replaceService($account, $old), IntegrationAccountRefused::class);

        $current = $this->weatherDraft($this->weatherSpecification(), new Some($account->fresh()));

        $this->assertThrows(
            fn () => $this->asActor($this->agentActor(), fn () => $this->replaceService($account, $current)),
            Throwable::class,
        );

        $this->asActor($this->newActor(), fn () => $this->replaceService($account, $current));
    }
}
