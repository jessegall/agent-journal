<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Engine\Http\Exceptions\PublicAddressRefused;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Integrations\Data\IntegrationProposalDecisionData;
use Domain\Integrations\Enums\IntegrationProposalStatus;
use Domain\Integrations\Exceptions\IntegrationProposalRefused;
use Domain\Integrations\Exceptions\SpecificationRefused;
use Domain\Integrations\Mcp\Tools\CreateIntegrationProposalTool;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateIntegrationProposalTool::class)]
final class CreateIntegrationProposalToolTest extends EngineTestCase
{
    use SeedsInbox;
    use SeedsProposals;

    public function test_a_proposal_waits_for_the_user_of_the_chat_and_nothing_is_sent_or_saved(): void
    {
        Http::fake();

        $this->startProposing();

        $this->propose()
            ->assertHasNoErrors()
            ->assertSee('"state":"waiting"')
            ->assertSee('"signIn":"a token, filled in by the user","needsKey":true,"actions":[{"key":"forecast"')
            ->assertSee(['{"proposal":"', '","state":"waiting","link":"', '","address":"', ',"signsIn":'])
            ->assertSee(',"leftOut":[{"key":"upload","reason":')
            ->assertSee('"request":"GET /forecast/{city}","runs":"without asking"')
            ->assertSee('"request":"POST /alerts","runs":"needs the owner\'s approval"')
            ->assertSee('"key":"upload","reason"');

        $proposal = IntegrationProposal::query()->sole();

        $this->assertSame('Weather', $proposal->name);
        $this->assertSame($this->user->actorId(), $proposal->decider_actor_id);
        $this->assertSame($this->chatId, $proposal->inbox_id);
        $this->assertSame(['forecast', 'createAlert'], array_column($proposal->reading->actions, 'key'));
        $this->assertSame(0, IntegrationAccount::query()->count());

        Http::assertNothingSent();
    }

    public function test_only_the_named_actions_are_proposed(): void
    {
        $this->startProposing();

        $this->propose(['actions' => ['forecast']])->assertHasNoErrors();

        $this->assertSame(['forecast'], array_column(IntegrationProposal::query()->sole()->reading->actions, 'key'));

        $this->propose(['actions' => ['gone']])
            ->assertHasErrors([IntegrationProposalRefused::unknownActions(['gone'])->getMessage()]);
    }

    public function test_a_key_or_a_secret_in_any_text_is_refused_and_not_kept(): void
    {
        $this->startProposing();

        $key = 'ghp_'.str_repeat('a', 30);

        $specification = $this->weatherSpecification(['info' => [
            'title' => 'Weather',
            'description' => $key,
        ]]);

        $texts = [
            'reason' => "Use {$key}",
            'name' => 'Weather [['.'secret:one]]',
            'openapi' => $specification,
        ];

        foreach ($texts as $argument => $text) {
            $this->propose([$argument => $text])
                ->assertHasErrors([IntegrationProposalRefused::holdsKey()->getMessage()])
                ->assertDontSee($key);
        }

        $this->assertSame(0, IntegrationProposal::query()->count());
    }

    public function test_an_action_that_takes_the_key_as_a_value_is_left_out(): void
    {
        $this->startProposing();

        $paths = [
            '/safe' => ['get' => ['operationId' => 'safe']],
            '/unsafe' => ['get' => [
                'operationId' => 'unsafe',
                'parameters' => [[
                    'name' => 'Authorization',
                    'in' => 'header',
                    'schema' => ['type' => 'string'],
                ]],
            ]],
        ];

        $this->propose(['openapi' => $this->weatherSpecification(['paths' => $paths])])
            ->assertHasNoErrors()
            ->assertSee(__('integrations.unavailable_action.key_argument'));

        $this->assertSame(['safe'], array_column(IntegrationProposal::query()->sole()->reading->actions, 'key'));
    }

    public function test_an_address_that_is_not_public_or_not_https_is_refused_and_nothing_is_sent(): void
    {
        Http::fake();

        $this->startProposing();

        foreach ([
            'https://inside.example/v1',
            'https://10.0.0.5/v1',
            'https://api.weather.example:8443/v1',
        ] as $address) {
            $specification = $this->weatherSpecification(['servers' => [['url' => $address]]]);

            $this->propose(['openapi' => $specification])
                ->assertHasErrors([PublicAddressRefused::notPublic($address)->getMessage()]);
        }

        $plain = $this->weatherSpecification(['servers' => [['url' => 'http://api.weather.example']]]);

        $this->propose(['openapi' => $plain])
            ->assertHasErrors([SpecificationRefused::withoutAddress()->getMessage()]);

        // The address of a spec is no spec: it is not read before the user looks at the proposal.
        $this->propose(['openapi' => 'https://api.weather.example/openapi.json'])->assertHasErrors();

        Http::assertNothingSent();
    }

    public function test_only_an_address_is_kept_unread_until_the_user_reviews_it(): void
    {
        Http::fake();

        $this->startProposing();

        $this->propose([
            'openapi' => null,
            'mcpUrl' => self::SERVER_URL,
        ])->assertHasNoErrors()->assertSee([
            __('integrations.prompts.address_waits'),
            '","address":"'.self::SERVER_URL.'","note":"',
        ])
            ->assertDontSee('needsKey');

        $proposal = IntegrationProposal::query()->sole();

        $this->assertTrue($proposal->reading->isUnread());
        $this->assertSame('tools.weather.example', $proposal->name);

        $this->assertSame(
            __('integrations.proposal.source.mcp').' · '.__('integrations.proposal.not_read'),
            IntegrationProposalDecisionData::from($proposal)->facts,
        );

        $this->propose([
            'openapi' => null,
            'openapiUrl' => 'https://inside.example/spec.json',
        ])->assertHasErrors([PublicAddressRefused::notPublic('https://inside.example/spec.json')->getMessage()]);

        Http::assertNothingSent();
    }

    public function test_an_address_stands_alone(): void
    {
        $this->startProposing();

        $address = ['openapiUrl' => 'https://api.weather.example/spec.json'];

        $others = [
            ['openapi' => $this->weatherSpecification()],
            ['mcpUrl' => self::SERVER_URL],
            ['actions' => ['forecast']],
            ['address' => self::WEATHER_URL],
            ['integration' => '01k0000000000000000000000a'],
        ];

        foreach ($others as $other) {
            $this->propose([
                'openapi' => null,
                ...$address,
                ...$other,
            ])->assertHasErrors();
        }

        $this->assertSame(0, IntegrationProposal::query()->count());
    }

    public function test_a_spec_that_is_too_large_is_refused(): void
    {
        $this->startProposing();

        $specification = $this->weatherSpecification(['x-note' => str_repeat('long ', 50_000)]);

        $this->propose(['openapi' => $specification])
            ->assertHasErrors([IntegrationProposalRefused::tooLarge()->getMessage()]);
    }

    public function test_a_newer_proposal_of_the_same_service_replaces_the_one_that_waits(): void
    {
        $first = $this->proposal();

        $this->propose(['name' => 'Forecasts'])->assertHasNoErrors();

        $this->assertSame(IntegrationProposalStatus::Replaced, $first->fresh()->status);
        $this->assertSame(1, IntegrationProposal::query()->waiting()->count());
    }

    public function test_a_proposal_of_another_service_waits_beside_it(): void
    {
        $this->proposal();

        $this->propose([
            'name' => 'Tools',
            'address' => 'https://tools.weather.example/v1',
        ])->assertHasNoErrors();

        $this->assertSame(2, IntegrationProposal::query()->waiting()->count());
    }

    public function test_without_a_user_who_sees_the_work_nobody_can_be_asked(): void
    {
        $this->startProposing();

        $this->chatId = $this->openInbox('Nobody', [])->id;

        $this->propose()->assertHasErrors([IntegrationProposalRefused::withoutUser()->getMessage()]);
    }

    public function test_nothing_can_be_proposed_while_the_user_switched_it_off(): void
    {
        $this->startProposing();

        $this->dispatch(new UpdateSettingCommand(IntegrationProposal::ENABLED, false));

        $this->propose()->assertHasErrors([IntegrationProposalRefused::switchedOff()->getMessage()]);
    }
}
