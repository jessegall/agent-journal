<?php

declare(strict_types=1);

namespace Tests\Profiles;

use App\Engine\Options\Some;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Publishing\Commands\ComparePublication\ComparePublicationCommand;
use App\Engine\Publishing\Commands\CreatePublicationVersion\CreatePublicationVersionCommand;
use App\Engine\Publishing\Commands\UpdateAgentPublication\UpdateAgentPublicationCommand;
use App\Engine\Publishing\Data\CreatePublicationVersionData;
use App\Engine\Publishing\Data\UpdateAgentPublicationData;
use App\Http\Data\DialogReferenceData;
use App\Http\Publishing\PublicationReviewDialog;
use Domain\Profiles\Tests\Support\SeedsAddressRequests;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PublicationReviewDialog::class)]
final class DeliveryToHiddenAgentTest extends EngineTestCase
{
    use SeedsAddressRequests;
    use SeedsToolkitImages;

    public function test_an_agent_of_a_hidden_profile_is_counted_apart_and_a_failed_delivery_can_be_tried_again(): void
    {
        $this->actor();

        $actorId = $this->behindActor();

        $this->hiddenProfile('checker', agentActorId: new Some($actorId));

        $this->dispatch(
            new UpdateAgentPublicationCommand($actorId, UpdateAgentPublicationData::new(0, 'The disk is full.')),
        );

        $this->get('/skills')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('pendingAction.label', self::publishLabelFor(__('core.publishing.review.journal_agents'))));

        $this->assertDialog('/skills', DialogReferenceData::to(
            PublicationReviewDialog::class,
        ), fn (AssertableInertia $dialog) => $dialog
            ->where('dialog.agents.0.note', __('core.publishing.review.internal'))
            ->where('dialog.agents.0.failure', 'The disk is full.')
            ->where('dialog.agents.0.retry.label', __('core.frontend.words.try_again')));
    }

    /**
     * The id of an online actor that would get other files than it has in use.
     */
    private function behindActor(): string
    {
        $actorId = $this->agentActor()->actorId();
        $data = CreatePublicationVersionData::new([]);

        $this->dispatch(new RecordActorPresenceCommand($actorId));
        $this->dispatch(new CreatePublicationVersionCommand($actorId, 0, $data));
        $this->dispatch(new ComparePublicationCommand($actorId, 'changed'));

        return $actorId;
    }

    /**
     * The label of the button that publishes to them.
     */
    private static function publishLabelFor(string $who): string
    {
        return __('core.publishing.review.publish', ['who' => $who]);
    }
}
