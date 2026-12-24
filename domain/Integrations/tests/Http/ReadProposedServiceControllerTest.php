<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Http;

use App\Engine\Options\Some;
use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Commands\RefuseIntegrationProposal\RefuseIntegrationProposalCommand;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Http\Controllers\ReadProposedServiceController;
use Domain\Integrations\Http\Dialogs\ProposalReadingDialog;
use Domain\Integrations\Http\Dialogs\ProposalReviewDialog;
use Domain\Integrations\Http\Dialogs\ServiceSignInDialog;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\PlaysRemoteServer;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ReadProposedServiceController::class)]
final class ReadProposedServiceControllerTest extends EngineTestCase
{
    use PlaysRemoteServer;
    use SeedsProposals;

    /**
     * Where the weather service keeps its spec.
     */
    private const string SPECIFICATION_URL = 'https://api.weather.example/spec.json';

    public function test_a_spec_is_read_once_the_user_reviews_it_and_the_approved_actions_stand_in_the_proposal(): void
    {
        Http::fake([
            'api.weather.example/spec.json' => Http::response($this->weatherSpecification(['security' => []])),
        ]);

        $draft = $this->reviewOf(['openapiUrl' => self::SPECIFICATION_URL]);

        Http::assertNothingSent();

        $read = $this->read($draft);

        $this->assertOpens(ProposalReviewDialog::class, $read);

        $this->post(route('integrations.services.approve', $this->openedDialogRecord()), [
            'name' => 'Weather',
            'reach' => IntegrationReach::AllChats->value,
            'chosen' => [
                'isAll' => true,
                'except' => [],
            ],
        ])->assertSessionHasNoErrors();

        $proposal = IntegrationProposal::query()->sole();
        $offered = IntegrationAccount::query()->sole()->describedDefinition();

        $this->assertSame(
            array_column($offered->actions, 'key'),
            array_column($proposal->reading->actions, 'key'),
        );

        $this->assertSame(self::WEATHER_URL, $proposal->reading->destination);
    }

    public function test_a_server_is_read_with_its_tools_under_the_name_the_agent_gave(): void
    {
        $this->playServer();

        $read = $this->read($this->reviewOf([
            'name' => 'Forecasts',
            'mcpUrl' => self::SERVER_URL,
        ]));

        $this->assertOpens(ProposalReviewDialog::class, $read);
        $this->assertSame('Forecasts', $this->drafts()->get($this->openedDialogRecord())->reading->name);
    }

    public function test_a_server_with_a_sign_in_of_its_own_asks_for_it_first(): void
    {
        $this->playServer(openSignIn: new Some([]));

        $this->assertOpens(
            ServiceSignInDialog::class,
            $this->read($this->reviewOf(['mcpUrl' => self::SERVER_URL])),
        );
    }

    public function test_an_address_without_an_answer_or_with_something_else_says_so_and_can_be_read_again(): void
    {
        $this->withExceptionHandling();

        Http::fake(['api.weather.example/spec.json' => Http::sequence()
            ->push('', 500)
            ->push('My weather service')
            ->push($this->weatherSpecification())]);

        $draft = $this->reviewOf(['openapiUrl' => self::SPECIFICATION_URL]);

        $this->read($draft)->assertSessionHasErrors(['address' => __('integrations.proposal_reading.not_reached')]);
        $this->read($draft)->assertSessionHasErrors(['address' => __('integrations.proposal_reading.no_actions')]);

        $this->assertOpens(ServiceSignInDialog::class, $this->read($draft));
    }

    public function test_a_proposal_the_user_denied_is_not_read(): void
    {
        Http::fake();

        $this->withExceptionHandling();

        $draft = $this->reviewOf(['openapiUrl' => self::SPECIFICATION_URL]);

        $this->dispatch(new RefuseIntegrationProposalCommand(IntegrationProposal::query()->sole()->id));

        $this->read($draft)->assertSessionHasErrors();

        Http::assertNothingSent();
    }

    /**
     * The draft the user reads after pressing Review on the address the agent gave.
     *
     * @param  array<string, mixed>  $arguments
     * @return string
     */
    private function reviewOf(array $arguments): string
    {
        $this->startProposing();

        $this->drafts();

        $this->propose([
            'openapi' => null,
            ...$arguments,
        ])->assertHasNoErrors();

        $review = $this->post(route('integrations.proposals.review', IntegrationProposal::query()->sole()->id));

        $this->assertOpens(ProposalReadingDialog::class, $review);

        return $this->openedDialogRecord();
    }

    /**
     * Reads the address of the draft.
     */
    private function read(string $draftId): TestResponse
    {
        return $this->from(route('integrations.index'))->post(route('integrations.services.read-proposed', $draftId));
    }

    /**
     * Expects the dialog to be the next step.
     *
     * @param  class-string  $dialog
     * @param  TestResponse  $response
     * @return void
     */
    private function assertOpens(string $dialog, TestResponse $response): void
    {
        $response->assertSessionHasNoErrors()->assertInertiaFlash('dialog.key', DialogReferenceData::to($dialog)->key);
    }
}
