<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\OutlineEntryData;
use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\UseDesignSystemVersion\UseDesignSystemVersionCommand;
use Domain\Artifacts\Dto\SystemStanding;
use Domain\Artifacts\Http\Data\RuleLineData;
use Domain\Artifacts\Http\Data\SystemActionData;
use Domain\Artifacts\Http\Data\SystemChangesData;
use Domain\Artifacts\Http\Data\SystemColourChangeData;
use Domain\Artifacts\Http\Data\SystemFactData;
use Domain\Artifacts\Http\Data\SystemRulesData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\SystemCatalog;
use Domain\Artifacts\Support\SystemStandings;
use Domain\Artifacts\System\RulesText;

/**
 * Reads the rules of a design system: what a person approves or takes over, and what changed against what they have.
 */
final readonly class SystemRulesReader
{
    public function __construct(
        private SystemCatalog $catalog,
        private SystemStandings $standings,
        private RulesText $rulesText,
    ) {}

    /**
     * @param  Artifact  $system
     * @param  Actor  $person
     * @return SystemRulesData
     */
    public function rulesOf(Artifact $system, Actor $person): SystemRulesData
    {
        $sheet = $this->catalog->of($system, $system->version);
        $standing = $this->standings->of($system, $person);
        $base = $this->baseOf($standing);
        $changes = Option::when($base > 0, fn (): SystemChangesData => $this->changesOf($system, $base));

        $outline = array_map(
            static fn (array $entry): OutlineEntryData => new OutlineEntryData(
                $entry['level'],
                $entry['text'],
                $entry['anchor'],
            ),
            $sheet['outline'],
        );

        return new SystemRulesData(
            $this->stateOf($standing),
            $this->noticeOf($standing),
            $this->actionOf($system, $standing),
            $standing->asks(),
            $sheet['rulesHtml'],
            $outline,
            $changes,
        );
    }

    /**
     * The version the person still has while something waits for them; 0 when nothing does.
     */
    private function baseOf(SystemStanding $standing): int
    {
        if ($standing->versionBehind() > 0) {
            return $standing->versionBehind();
        }

        $approved = $standing->approvedVersion();

        if ($standing->waitsForYes() && $approved < $standing->version) {
            return $approved;
        }

        return 0;
    }

    /**
     * Where the person stands; none while the system is chosen nowhere.
     *
     * @param  SystemStanding  $standing
     * @return Option<string>
     */
    private function stateOf(SystemStanding $standing): Option
    {
        if ($standing->choices === []) {
            return new None();
        }

        if ($standing->versionBehind() > 0) {
            return new Some(__('artifacts.system.waits', ['version' => $standing->version]));
        }

        $approved = array_all($standing->shown(), static fn ($choice): bool => $choice->hasApprovedRules());

        $line = $approved ? __('artifacts.system.follows') : __('artifacts.system.needs_approval');

        return new Some($line);
    }

    /**
     * @param  SystemStanding  $standing
     * @return Option<string>
     */
    private function noticeOf(SystemStanding $standing): Option
    {
        if ($standing->versionBehind() > 0) {
            return new Some(__('artifacts.system.you_use', ['version' => $standing->versionBehind()]));
        }

        return Option::when($standing->waitsForYes(), static fn (): string => __('artifacts.system.not_given'));
    }

    /**
     * The press that takes the newest version, or else the yes to its rules.
     *
     * @param  Artifact  $system
     * @param  SystemStanding  $standing
     * @return Option<SystemActionData>
     */
    private function actionOf(Artifact $system, SystemStanding $standing): Option
    {
        if ($standing->versionBehind() > 0) {
            return new Some(new SystemActionData(
                __('artifacts.system.use_version', ['version' => $system->version]),
                ReaderActionAddress::of(UseDesignSystemVersionCommand::class, $system->id),
                $system->version,
                new None(),
            ));
        }

        return Option::when($standing->waitsForYes(), static fn (): SystemActionData => new SystemActionData(
            __('artifacts.system.use_rules'),
            ReaderActionAddress::of(ApproveDesignSystemRulesCommand::class, $system->id),
            $system->version,
            new None(),
        ));
    }

    /**
     * What the newest version changed against the version of the number.
     */
    private function changesOf(Artifact $system, int $base): SystemChangesData
    {
        $before = $this->catalog->of($system, $base);
        $after = $this->catalog->of($system, $system->version);
        $earlier = Option::fromValue($before['rules'][0] ?? null);
        $now = Option::fromValue($after['rules'][0] ?? null);

        $lines = array_map(
            static fn (array $line): RuleLineData => new RuleLineData($line['text'], $line['type'], $line['change']),
            $this->rulesText->lines($now, $earlier),
        );

        $changed = count(array_filter($lines, static fn (RuleLineData $line): bool => $line->change->isDefined()));
        $colours = $this->colourChanges($before, $after);
        $components = $this->componentChanges($before['components'], $after['components']);

        return new SystemChangesData(
            __('artifacts.system.changes_in', ['version' => $system->version]),
            trans_choice('artifacts.system.lines', $changed, ['count' => $changed]),
            $changed + count($colours) + count($components),
            $colours,
            $components,
            $lines,
        );
    }

    /**
     * The colours that look another way in the first theme.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return list<SystemColourChangeData>
     */
    private function colourChanges(array $before, array $after): array
    {
        $earlier = [];

        foreach ($before['colours'] as $colour) {
            $earlier[$colour['name']] = (string) array_first($colour['values']);
        }

        $changes = [];

        foreach ($after['colours'] as $colour) {
            $now = (string) array_first($colour['values']);
            $was = $earlier[$colour['name']] ?? $now;

            if ($was !== $now) {
                $changes[] = new SystemColourChangeData($colour['name'], $was, $now);
            }
        }

        return $changes;
    }

    /**
     * The components that are new, gone or have other files.
     *
     * @param  array<string, array{digest: string}>  $before
     * @param  array<string, array{digest: string}>  $after
     * @return list<SystemFactData>
     */
    private function componentChanges(array $before, array $after): array
    {
        $changes = [];

        foreach ($after as $name => $component) {
            $earlier = $before[$name] ?? null;

            if ($earlier === null) {
                $changes[] = new SystemFactData((string) $name, __('artifacts.system.added'), true);
            } elseif ($earlier['digest'] !== $component['digest']) {
                $changes[] = new SystemFactData((string) $name, __('artifacts.system.component_changed'), false);
            }
        }

        foreach (array_diff_key($before, $after) as $name => $component) {
            $changes[] = new SystemFactData((string) $name, __('artifacts.system.removed'), false);
        }

        return $changes;
    }
}
