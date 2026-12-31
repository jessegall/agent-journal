<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Domain\Artifacts\Data\VersionInteractionsData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Still\LeftOut;
use Domain\Artifacts\Still\PartFiller;
use Domain\Artifacts\Still\ScreenFilter;
use Domain\Artifacts\Still\ScreenList;
use Domain\Artifacts\Still\ScreenMode;
use Domain\Artifacts\Still\ScreenNotShown;
use Domain\Artifacts\Still\ScreenShell;
use Domain\Artifacts\Still\ScreenText;
use Domain\Artifacts\Still\StillElement;
use Domain\Artifacts\Still\StyleReader;
use Illuminate\Filesystem\Filesystem;
use Psr\Log\LoggerInterface;

/**
 * Finds whether a version of a design has anything that does something when it is played.
 */
final readonly class InteractionFinder
{
    private const string SHELL = __DIR__.'/../../resources/still/shell.html';

    /**
     * The elements a person changes or opens.
     */
    private const array WORKED_ELEMENTS = ['input', 'select', 'textarea', 'details', 'summary'];

    public function __construct(
        private Filesystem $files,
        private ArtifactDisk $disk,
        private LoggerInterface $log,
    ) {}

    /**
     * Whether a screen keeps a script, a handler, a field, a part that folds, or a link to another screen or to a place
     * in its own; never for a design system, which is not played.
     *
     * @param  ArtifactType  $type
     * @param  array<string, string>  $digests  the digest of each file of the version by its name
     * @param  list<string>  $screens  the names of its screens
     * @return VersionInteractionsData
     */
    public function searched(ArtifactType $type, array $digests, array $screens): VersionInteractionsData
    {
        $isInteractive = $this->isInAny($type, $digests, $screens);

        return VersionInteractionsData::from(['isInteractive' => $isInteractive]);
    }

    /**
     * @param  ArtifactType  $type
     * @param  array<string, string>  $digests
     * @param  list<string>  $screens
     * @return bool
     */
    private function isInAny(ArtifactType $type, array $digests, array $screens): bool
    {
        if ($type->is(ArtifactType::System)) {
            return false;
        }

        $parts = [];

        foreach ($digests as $name => $digest) {
            if (str_starts_with($name, 'parts/')) {
                $parts[basename($name, '.html')] = $this->disk->read($digest);
            }
        }

        foreach ($screens as $screen) {
            $digest = $digests[$type->sourceOfScreen($screen)] ?? null;

            if ($digest === null) {
                continue;
            }

            $html = $this->disk->read($digest);
            $others = array_values(array_diff($screens, [$screen]));

            if ($this->isInScreen($html, $parts, $others)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the screen as it would be played has an interaction; false for one that cannot be read.
     *
     * @param  string  $html
     * @param  array<string, string>  $parts  the parts by the name a screen asks them by
     * @param  list<string>  $others  the names of the other screens
     * @return bool
     */
    public function isInScreen(string $html, array $parts = [], array $others = []): bool
    {
        $text = new ScreenText(new ScreenShell($this->files->get(self::SHELL)));
        $leftOut = new LeftOut();

        try {
            $body = $text->body($html);

            new PartFiller($text)->fill($body, $parts, $leftOut);

            $filter = new ScreenFilter(new StyleReader($leftOut, []), $leftOut, ScreenMode::Playing);

            [$root] = $filter->filter($body);
        } catch (ScreenNotShown $refusal) {
            $this->log->warning("A screen could not be searched for interactions: {$refusal->reason->value}");

            return false;
        }

        $waiting = [$root];

        while ($waiting !== []) {
            $element = array_pop($waiting);

            if ($this->isInteraction($element, $others)) {
                return true;
            }

            foreach ($element->children as $child) {
                if ($child instanceof StillElement) {
                    $waiting[] = $child;
                }
            }
        }

        return false;
    }

    /**
     * @param  StillElement  $element
     * @param  list<string>  $others
     * @return bool
     */
    private function isInteraction(StillElement $element, array $others): bool
    {
        if ($element->name === 'script') {
            $code = implode(array_filter($element->children, is_string(...)));

            return strlen(trim($code)) > 0;
        }

        if (in_array($element->name, self::WORKED_ELEMENTS, true)) {
            return true;
        }

        foreach (array_keys($element->attributes) as $name) {
            if (preg_match(ScreenList::EVENT_ATTRIBUTE, $name) === 1) {
                return true;
            }
        }

        if ($element->name === 'a' && ($element->has('href') || $element->has('data-artifact'))) {
            return true;
        }

        return $element->attribute('data-screen')
            ->map(in_array(?, $others, true))
            ->getOrElse(false);
    }
}
