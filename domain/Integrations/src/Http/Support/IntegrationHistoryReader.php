<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Integrations\Data\IntegrationVersionLineData;
use Domain\Integrations\Dto\ServiceDifference;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationVersion;
use Illuminate\Support\Collection;

/**
 * Reads the history of an integration: each version with what differs from the one before, and undoing the newest.
 */
final readonly class IntegrationHistoryReader
{
    /**
     * The most versions shown.
     */
    private const int SHOWN_LIMIT = 50;

    public function __construct(private ActorNameReader $names, private CurrentActor $current) {}

    /**
     * The versions of the integration, the newest first.
     *
     * @param  IntegrationAccount  $account
     * @return list<IntegrationVersionLineData>
     */
    public function linesOf(IntegrationAccount $account): array
    {
        $versions = $account->versions()->newestNumberFirst()->limit(self::SHOWN_LIMIT + 1)->get()->toBase();
        $names = $this->names->namesOf(self::peopleOf($versions));
        $lines = [];

        foreach ($versions->take(self::SHOWN_LIMIT) as $index => $version) {
            $previous = Option::fromValue($versions->get($index + 1));

            $lines[] = new IntegrationVersionLineData(
                number: $version->number,
                title: __('integrations.history.version', ['number' => $version->number]),
                change: self::changeOf($version, $previous),
                people: self::creditOf($version, $names),
                at: $version->created_at->toIso8601String(),
                undo: $previous
                    ->filter(fn (): bool => $version->number === $account->version && $this->isOwner($account))
                    ->map(static fn (IntegrationVersion $before): PageActionData => self::undoOf($version, $before)),
            );
        }

        return $lines;
    }

    /**
     * Whether the viewer may undo a version.
     */
    private function isOwner(IntegrationAccount $account): bool
    {
        return $account->isOwnedBy($this->current->actor());
    }

    /**
     * Everyone who proposed or approved one of the versions.
     *
     * @param  Collection<int, IntegrationVersion>  $versions
     * @return list<string>
     */
    private static function peopleOf(Collection $versions): array
    {
        return $versions
            ->flatMap(static fn (IntegrationVersion $version): array => [
                $version->approver_actor_id,
                ...$version->proposer_actor_id,
            ])
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Who made the version: the agent that proposed it with who approved it, or its owner alone.
     *
     * @param  IntegrationVersion  $version
     * @param  array<string, string>  $names
     * @return string
     */
    private static function creditOf(IntegrationVersion $version, array $names): string
    {
        $approver = $names[$version->approver_actor_id] ?? $version->approver_actor_id;

        return $version->proposer_actor_id
            ->map(static fn (string $proposer): string => __('integrations.history.proposed', [
                'agent' => $names[$proposer] ?? $proposer,
                'name' => $approver,
            ]))
            ->getOrElse(__('integrations.history.by', ['name' => $approver]));
    }

    /**
     * What differs from the version before: the actions, the address, the name and the sign-in.
     *
     * @param  IntegrationVersion  $version
     * @param  Option<IntegrationVersion>  $previous
     * @return string
     */
    private static function changeOf(IntegrationVersion $version, Option $previous): string
    {
        foreach ($version->restored_number as $restored) {
            return __('integrations.history.restored', ['number' => $restored]);
        }

        foreach ($previous as $before) {
            $facts = Option::fromValue(self::differencesOf($version, $before));

            return $facts->map(static fn (array $given): string => implode(' · ', $given))
                ->getOrElse(__('integrations.history.unchanged'));
        }

        return __('integrations.history.added');
    }

    /**
     * Everything a user can see that differs between two versions.
     *
     * @param  IntegrationVersion  $version
     * @param  IntegrationVersion  $before
     * @return list<string>
     */
    private static function differencesOf(IntegrationVersion $version, IntegrationVersion $before): array
    {
        $definition = $version->definition;
        $earlier = $before->definition;
        $facts = [];

        if ($definition->destination !== $earlier->destination) {
            $facts[] = __('integrations.proposal.new_address');
        }

        if ($version->name !== $before->name) {
            $facts[] = __('integrations.proposal.new_name');
        }

        if ($definition->signInLabel() !== $earlier->signInLabel()) {
            $facts[] = __('integrations.history.new_sign_in');
        }

        return [...$facts, ...ServiceDifference::between($earlier->actions, $definition->actions)->facts()];
    }

    /**
     * Undoing the version, which brings the one before it back.
     */
    private static function undoOf(IntegrationVersion $version, IntegrationVersion $before): PageActionData
    {
        $href = route('integrations.versions.undo', [
            'integration' => $version->account_id,
            'version' => $version->number,
        ]);

        return PageActionData::post(__('integrations.history.undo'), $href)
            ->withConfirm(__('integrations.history.undo_question', ['number' => $version->number]))
            ->withConfirmLine(__('integrations.history.undo_line', ['number' => $before->number]));
    }
}
