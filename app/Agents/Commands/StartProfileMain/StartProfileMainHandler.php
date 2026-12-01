<?php

declare(strict_types=1);

namespace App\Agents\Commands\StartProfileMain;

use App\Agents\Commands\StartAgent\StartAgentCommand;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Enums\ConversationModeType;
use App\Agents\Exceptions\ProfileCannotCoordinate;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\Agent;
use App\Models\Drivers\DriverConversation;
use App\Models\Profiles\Profile;
use App\Sessions\Contracts\ProfileSelections;
use App\Sessions\Contracts\StartPreflight;
use App\Sessions\Enums\StartOriginType;
use App\Sessions\StartPreviews;
use App\Sessions\StartReceipt;
use App\Sessions\Values\WorkspaceIdentity;
use App\Values\StartRequest;
use Generator;

/**
 * Resolves the main profile's selection and runs Core's StartAgentCommand with it as a nested command, so the accepted
 * request keeps the revision and policy it was selected under.
 */
final readonly class StartProfileMainHandler implements CommandHandler
{
    public function __construct(
        private ProfileSelections $profiles,
        private StartPreflight $preflight,
        private StartPreviews $previews,
        private DriverCatalogue $drivers,
    ) {}

    /**
     * @return Generator<int, StartAgentCommand, StartReceipt, StartReceipt>
     *
     * @throws ProfileCannotCoordinate
     */
    public function handle(StartProfileMainCommand $command): Generator
    {
        $profile = $this->profiles->select(
            $command->profile,
            $command->requested,
            $command->driverKey,
            $command->effort,
        );

        if (! $profile->base->isCoordinator()) {
            throw ProfileCannotCoordinate::for($command->profile);
        }

        $agent = Agent::query()->findOrFail($command->agentId);

        $driverType = $this->previews->preview(
            $agent,
            $command->driverKey,
            $command->driverType,
            $command->requested,
            $profile->defaults,
            null,
        )->driverType;

        $policy = $agent->placedPolicy($profile->startPolicy());

        $this->preflight->assertAdmitted($profile->proposalUnder($policy, $driverType, $command->requested->model));

        $family = $profile->selection->driver;
        $conversationId = $command->conversationId ?? $this->resumableLatest($command, $family, $driverType);

        $target = $conversationId === null
            ? null
            : DriverConversation::findContinuable(
                $conversationId,
                $agent->id,
                $profile->selection->driver,
                null,
                WorkspaceIdentity::ofAgent($agent),
            );

        return yield new StartAgentCommand(new StartRequest(
            $command->requestId,
            $command->agentId,
            $profile->selection,
            StartOriginType::MainStart,
            null,
            null,
            $conversationId === null ? ConversationModeType::New : ConversationModeType::Resume,
            null,
            $policy,
            conversationTarget: $target?->native_id,
            driverType: $driverType,
            chosenAccount: $command->chosenAccount,
            savesDriverType: $command->shouldSaveDriverType,
            previewRevision: $command->previewRevision,
            conversationId: $target?->id,
        ));
    }

    /**
     * The agent's latest conversation when the start's driver can resume it; a driver that cannot begins a new one.
     */
    private function resumableLatest(
        StartProfileMainCommand $command,
        string $family,
        DriverType $driverType,
    ): string|null {
        if ($command->latestConversationId === null || ! $this->drivers->canResume($family, $driverType)) {
            return null;
        }

        return $command->latestConversationId;
    }
}
