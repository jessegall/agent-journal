<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Actions\ReaderActionAddress;
use Domain\Artifacts\Commands\ApproveDesignSystemRules\ApproveDesignSystemRulesCommand;
use Domain\Artifacts\Commands\UseDesignSystemVersion\UseDesignSystemVersionCommand;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Http\Data\RuleLineData;
use Domain\Artifacts\Http\Data\ScreenFrameData;
use Domain\Artifacts\Http\Data\SwatchData;
use Domain\Artifacts\Http\Data\SystemActionData;
use Domain\Artifacts\Http\Data\SystemGetData;
use Domain\Artifacts\Http\Data\SystemPageData;
use Domain\Artifacts\Http\Data\SystemPartData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactSystemChoice;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Support\ArtifactLimits;
use Domain\Artifacts\Support\DesignSystemService;
use Domain\Artifacts\System\RulesText;
use Domain\Artifacts\System\SystemContent;
use Domain\Artifacts\System\SystemToken;
use Domain\Artifacts\System\SystemTokens;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Collection;

/**
 * Reads what the page of a design system shows: where it is chosen, its rules, values and components.
 */
final readonly class SystemReader
{
    private const int MADE_LENGTH = 12;

    public function __construct(
        private ArtifactDisk $disk,
        private DesignSystemService $choosing,
        private RulesText $rulesText,
        private UrlGenerator $urls,
    ) {}

    /**
     * The page of the newest version, for the person who looks.
     */
    public function pageOf(Artifact $system, Actor $person): SystemPageData
    {
        $files = $system->filesAt($system->version);
        $choices = $this->choosing->allOf($system->id);
        $mine = $this->choosing->changeableAmong($person, $choices);
        $shown = $mine === [] ? $choices : $mine;

        return new SystemPageData(
            $this->chosenLine($system),
            __('artifacts.system.version_line', [
                'version' => $system->version,
                'when' => $system->updated_at?->diffForHumans() ?? '',
            ]),
            $this->newerOf($system, $mine),
            $this->rulesOf($system, $files, $shown),
            $this->approveOf($system, $files, $mine),
            $this->getsOf($shown),
            $this->coloursOf($files),
            $this->fontsOf($files),
            $this->partsOf($system),
        );
    }

    /**
     * Where it is chosen: for the journal, and by how many projects.
     */
    private function chosenLine(Artifact $system): string
    {
        $isJournal = ArtifactSystemChoice::query()->forSystem($system->id)->inScope(ArtifactSystemChoice::JOURNAL)
            ->exists();

        $projects = ArtifactSystemChoice::query()->forSystem($system->id)->forProjects()->count();
        $words = $isJournal ? [__('artifacts.system.of_journal')] : [];

        if ($projects > 0) {
            $words[] = trans_choice('artifacts.system.used_by', $projects, ['count' => $projects]);
        }

        if ($words === []) {
            return __('artifacts.system.not_chosen');
        }

        return implode(' · ', $words);
    }

    /**
     * That a newer version is there than the one the person uses somewhere.
     *
     * @param  Artifact  $system
     * @param  list<ArtifactSystemChoice>  $mine
     * @return Option<SystemActionData>
     */
    private function newerOf(Artifact $system, array $mine): Option
    {
        $behind = array_filter($mine, static fn (ArtifactSystemChoice $choice): bool => $choice->version < $system->version);

        if ($behind === []) {
            return new None();
        }

        $used = array_map(static fn (ArtifactSystemChoice $choice): int => $choice->version, $behind);

        return new Some(new SystemActionData(
            __('artifacts.system.use_version', ['version' => $system->version]),
            ReaderActionAddress::of(UseDesignSystemVersionCommand::class, $system->id),
            $system->version,
            new Some(__('artifacts.system.newer', [
                'version' => $system->version,
                'used' => min($used),
            ])),
        ));
    }

    /**
     * The rules, with what changed since those a person last approved.
     *
     * @param  Artifact  $system
     * @param  Collection<string, ArtifactFile>  $files
     * @param  array<array-key, ArtifactSystemChoice>  $choices
     * @return list<RuleLineData>
     */
    private function rulesOf(Artifact $system, Collection $files, array $choices): array
    {
        $rules = $this->textOf($files, SystemContent::RULES_FILE);
        $approved = 0;

        foreach ($choices as $choice) {
            $approved = max($approved, $choice->rules_version->getOrElse(0));
        }

        $earlier = new None();

        if ($approved > 0 && $approved < $system->version) {
            $before = $system->filesAt($approved);

            $earlier = Option::when(
                $before->has(SystemContent::RULES_FILE),
                fn (): string => implode([...$this->textOf($before, SystemContent::RULES_FILE)]),
            );
        }

        return array_map(
            static fn (array $line): RuleLineData => new RuleLineData($line['text'], $line['type'], $line['change']),
            $this->rulesText->lines($rules, $earlier),
        );
    }

    /**
     * The approval of the newest version's rules, where the person uses it and has not approved them.
     *
     * @param  Artifact  $system
     * @param  Collection<string, ArtifactFile>  $files
     * @param  list<ArtifactSystemChoice>  $mine
     * @return Option<SystemActionData>
     */
    private function approveOf(Artifact $system, Collection $files, array $mine): Option
    {
        $waiting = array_filter($mine, static fn (ArtifactSystemChoice $choice): bool => $choice->version === $system->version
            && ! $choice->hasApprovedRules());

        $isTaken = $this->rawTextOf($files, SystemContent::RULES_FILE)->flatMap($this->rulesText->faultIn(...))->isEmpty();

        return Option::when($waiting !== [] && $isTaken, function () use ($system, $files, $mine): SystemActionData {
            $lines = $this->rulesOf($system, $files, $mine);

            $changed = count(array_filter(
                $lines,
                static fn (RuleLineData $line): bool => $line->change->select('added')->isDefined(),
            ));

            $count = count(array_filter(
                $lines,
                static fn (RuleLineData $line): bool => $line->change->select('removed')->isEmpty(),
            ));

            $words = [trans_choice('artifacts.system.lines', $count, ['count' => $count])];

            if ($changed > 0) {
                $words[] = trans_choice('artifacts.system.changed', $changed, ['count' => $changed]);
            }

            $note = new Some(implode(' · ', $words));

            return new SystemActionData(
                __('artifacts.system.use_rules'),
                ReaderActionAddress::of(ApproveDesignSystemRulesCommand::class, $system->id),
                $system->version,
                $note,
            );
        });
    }

    /**
     * What agents get of it now; nothing while it is chosen nowhere.
     *
     * @param  array<array-key, ArtifactSystemChoice>  $choices
     * @return list<SystemGetData>
     */
    private function getsOf(array $choices): array
    {
        if ($choices === []) {
            return [];
        }

        $version = min(array_map(static fn (ArtifactSystemChoice $choice): int => $choice->version, $choices));
        $hasRules = array_all($choices, static fn (ArtifactSystemChoice $choice): bool => $choice->hasApprovedRules());
        $given = __('artifacts.system.not_yet');

        if ($hasRules) {
            $given = __('artifacts.page.version', ['version' => $version]);
        }

        return [
            new SystemGetData(
                __('artifacts.system.gets_values'),
                __('artifacts.system.gets_values_detail'),
                $given,
                $hasRules,
            ),
            new SystemGetData(__('artifacts.system.gets_rules'), __('artifacts.system.gets_rules_detail'), $given, $hasRules),
        ];
    }

    /**
     * @param  Collection<string, ArtifactFile>  $files
     * @return list<SwatchData>
     */
    private function coloursOf(Collection $files): array
    {
        $swatches = [];

        foreach ($this->textOf($files, 'tokens.json')->flatMap(SystemTokens::read(...)) as $tokens) {
            $theme = $tokens->themes()[0] ?? '';

            $swatches = array_map(
                static fn (SystemToken $token): SwatchData => new SwatchData($token->name, $token->valueIn($theme)),
                $tokens->colours(),
            );
        }

        return $swatches;
    }

    /**
     * @param  Collection<string, ArtifactFile>  $files
     * @return list<string>
     */
    private function fontsOf(Collection $files): array
    {
        $fonts = [];

        foreach ($this->textOf($files, 'tokens.json')->flatMap(SystemTokens::read(...)) as $tokens) {
            $fonts = array_values(array_filter($tokens->values()['fonts'] ?? [], is_string(...)));
        }

        return $fonts;
    }

    /**
     * Each page and component of the newest version with its screen.
     *
     * @param  Artifact  $system
     * @return list<SystemPartData>
     */
    private function partsOf(Artifact $system): array
    {
        $parts = [];

        foreach ($system->versionNumbered($system->version) as $version) {
            $screens = ArtifactScreen::query()->forVersion($version->id)->limit(ArtifactLimits::SYSTEM_SCREEN_LIMIT)->get();

            foreach ($screens->values() as $at => $screen) {
                $parts[] = $this->partOf($system, $screen, $at + 1);
            }
        }

        return $parts;
    }

    /**
     * @param  Artifact  $system
     * @param  ArtifactScreen  $screen
     * @param  int  $number
     * @return SystemPartData
     */
    private function partOf(Artifact $system, ArtifactScreen $screen, int $number): SystemPartData
    {
        $isShown = $screen->state->is(ScreenState::Shown);

        $frame = Option::when($isShown, fn (): ScreenFrameData => new ScreenFrameData(
            $this->addressOf($screen),
            $screen->title,
            $screen->width,
            Option::when($screen->height > 0, static fn (): int => $screen->height),
        ));

        $href = $this->urls->route('artifacts.version', [
            $system->id,
            $system->version,
            'screen' => $number,
        ]);

        $line = Option::when(! $isShown, static fn (): string => $screen->isWaiting()
            ? __('artifacts.screen.getting_ready')
            : __('artifacts.screen.not_shown'));

        return new SystemPartData($screen->title, $href, $frame, $line);
    }

    /**
     * @param  ArtifactScreen  $screen
     * @return string
     */
    private function addressOf(ArtifactScreen $screen): string
    {
        $address = $this->urls->route('artifacts.screens.show', $screen->id, absolute: false);

        foreach ($screen->file_digest as $digest) {
            $address .= '?made='.substr($digest, 0, self::MADE_LENGTH);
        }

        return $address;
    }

    /**
     * The text of the file of the version; none when it has none of the name or it is no text.
     *
     * @param  Collection<string, ArtifactFile>  $files
     * @param  string  $name
     * @return Option<string>
     */
    private function textOf(Collection $files, string $name): Option
    {
        return $this->rawTextOf($files, $name)->filter(static fn (string $text): bool => mb_check_encoding($text, 'UTF-8'));
    }

    /**
     * What the file of the version holds; none when it has none of the name.
     *
     * @param  Collection<string, ArtifactFile>  $files
     * @param  string  $name
     * @return Option<string>
     */
    private function rawTextOf(Collection $files, string $name): Option
    {
        return Option::fromValue($files->get($name))->map(fn (ArtifactFile $file): string => $this->disk->read($file->digest));
    }
}
