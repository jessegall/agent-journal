<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\UseDesignSystemVersion\UseDesignSystemVersionCommand;
use Domain\Artifacts\Data\SheetComponentData;
use Domain\Artifacts\Data\SystemSheetData;
use Domain\Artifacts\Dto\SystemStanding;
use Domain\Artifacts\Http\Data\RuleLineData;
use Domain\Artifacts\Http\Data\SystemActionData;
use Domain\Artifacts\Http\Data\SystemChangesData;
use Domain\Artifacts\Http\Data\SystemColourChangeData;
use Domain\Artifacts\Http\Data\SystemFactData;
use Domain\Artifacts\Http\Data\SystemRulesData;
use Domain\Artifacts\Http\Data\SystemStandingData;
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
     * The rules of the newest version of the system.
     */
    public function rulesOf(Artifact $system): SystemRulesData
    {
        $sheet = $this->catalog->of($system, $system->version);

        return SystemRulesData::from([
            'html' => $sheet->rulesHtml,
            'outline' => $sheet->outline,
        ]);
    }

    /**
     * Where the person stands, with what changed since the version approved.
     */
    public function standingOf(Artifact $system, Actor $person): SystemStandingData
    {
        $standing = $this->standings->of($system, $person);
        $base = $this->baseOf($standing);
        $changes = Option::when($base > 0, fn (): SystemChangesData => $this->changesOf($system, $base));

        return SystemStandingData::from([
            'state' => $this->stateOf($standing),
            'notice' => $this->noticeOf($standing),
            'action' => $this->actionOf($system, $standing),
            'asks' => $standing->asks(),
            'changes' => $changes,
        ]);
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

        if ($standing->isWaitingForYes() && $approved < $standing->version) {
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

        return Option::when($standing->isWaitingForYes(), static fn (): string => __('artifacts.system.not_given'));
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
            $label = __('artifacts.system.use_version', ['version' => $system->version]);

            return new Some($this->action($system, $label, UseDesignSystemVersionCommand::class));
        }

        return Option::when($standing->isWaitingForYes(), fn (): SystemActionData => $this->action(
            $system,
            __('artifacts.system.use_rules'),
            ApproveDesignSystemRulesCommand::class,
        ));
    }

    /**
     * The press with this label that runs the command for the newest version.
     *
     * @param  Artifact  $system
     * @param  string  $label
     * @param  class-string<Command>  $command
     * @return SystemActionData
     */
    private function action(Artifact $system, string $label, string $command): SystemActionData
    {
        return SystemActionData::from([
            'label' => $label,
            'href' => ReaderActionAddress::of($command, $system->id),
            'version' => $system->version,
            'note' => new None(),
        ]);
    }

    /**
     * What the newest version changed against the version of the number.
     */
    private function changesOf(Artifact $system, int $base): SystemChangesData
    {
        $before = $this->catalog->of($system, $base);
        $after = $this->catalog->of($system, $system->version);
        $lines = $this->rulesText->lines($after->rules, $before->rules);

        $changed = count(array_filter($lines, static fn (RuleLineData $line): bool => $line->change->isDefined()));
        $colours = $this->colourChanges($before, $after);
        $components = $this->componentChanges($before->components, $after->components);

        return SystemChangesData::from([
            'title' => __('artifacts.system.changes_in', ['version' => $system->version]),
            'summary' => trans_choice('artifacts.system.lines', $changed, ['count' => $changed]),
            'count' => $changed + count($colours) + count($components),
            'colours' => $colours,
            'components' => $components,
            'lines' => $lines,
        ]);
    }

    /**
     * The colours that look another way in the first theme.
     *
     * @param  SystemSheetData  $before
     * @param  SystemSheetData  $after
     * @return list<SystemColourChangeData>
     */
    private function colourChanges(SystemSheetData $before, SystemSheetData $after): array
    {
        $earlier = [];

        foreach ($before->colours as $colour) {
            $earlier[$colour->name] = (string) array_first($colour->values);
        }

        $changes = [];

        foreach ($after->colours as $colour) {
            $now = (string) array_first($colour->values);
            $was = $earlier[$colour->name] ?? $now;

            if ($was !== $now) {
                $changes[] = SystemColourChangeData::from([
                    'name' => $colour->name,
                    'before' => $was,
                    'after' => $now,
                ]);
            }
        }

        return $changes;
    }

    /**
     * The components that are new, gone or have other files.
     *
     * @param  array<string, SheetComponentData>  $before
     * @param  array<string, SheetComponentData>  $after
     * @return list<SystemFactData>
     */
    private function componentChanges(array $before, array $after): array
    {
        $changes = [];

        foreach ($after as $name => $component) {
            $earlier = $before[$name] ?? null;

            if ($earlier === null) {
                $changes[] = SystemFactData::good((string) $name, __('artifacts.system.added'));
            } elseif ($earlier->digest !== $component->digest) {
                $changes[] = SystemFactData::plain((string) $name, __('artifacts.system.component_changed'));
            }
        }

        foreach (array_diff_key($before, $after) as $name => $component) {
            $changes[] = SystemFactData::plain((string) $name, __('artifacts.system.removed'));
        }

        return $changes;
    }
}
