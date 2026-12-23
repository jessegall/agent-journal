<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Data\CheckPanelData;
use Domain\Plugins\Data\CheckPanelRowData;
use Domain\Plugins\Enums\PluginPanelType;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Translation\Translator;

/**
 * Builds the result panels of a check run from what it stored: the findings and the coverage. A rule or reason the
 * language file knows reads in its words; any other is shown as the plain text the checker gave, never as markup.
 */
final readonly class CheckPanels
{
    /**
     * The shape of a rule id or reason code that may name a text of the language file.
     */
    private const string CODE_PATTERN = '/^[a-z0-9_-]{1,64}$/';

    public function __construct(private Translator $translator) {}

    /**
     * The findings panel, then the coverage panel, of the run.
     *
     * @param  PluginCheckRun  $run
     * @return list<CheckPanelData>
     */
    public function of(PluginCheckRun $run): array
    {
        return [$this->findingsOf($run), $this->coverageOf($run)];
    }

    /**
     * Each finding as its rule and its place.
     */
    private function findingsOf(PluginCheckRun $run): CheckPanelData
    {
        $rows = [];

        foreach ((array) ($run->findings ?? []) as $finding) {
            $fields = is_array($finding) ? $finding : [];
            $place = (string) ($fields['path'] ?? '').':'.(string) ($fields['line'] ?? '');

            $rows[] = $this->rowOf('rules', (string) ($fields['rule'] ?? ''), $place);
        }

        return CheckPanelData::from([
            'type' => PluginPanelType::Findings,
            'title' => __('plugins.panels.findings.title'),
            'rows' => $rows,
            'emptyText' => __('plugins.panels.findings.empty'),
        ]);
    }

    /**
     * Each rule the check skipped for a file, with why, and why the whole run fell short.
     */
    private function coverageOf(PluginCheckRun $run): CheckPanelData
    {
        $coverage = (array) ($run->coverage ?? []);
        $rows = [];

        foreach ((array) ($coverage['skipped'] ?? []) as $skipped) {
            $fields = is_array($skipped) ? $skipped : [];
            $reason = $this->labelOf('reasons', (string) ($fields['reason'] ?? ''));
            $names = array_filter([(string) ($fields['rule'] ?? ''), (string) ($fields['file'] ?? '')]);
            $label = (string) array_shift($names);

            $rows[] = $this->rowOf('rules', $label, implode(' · ', [...$names, $reason]));
        }

        if (isset($coverage['reason'])) {
            $rows[] = $this->rowOf('reasons', (string) $coverage['reason'], '');
        }

        return CheckPanelData::from([
            'type' => PluginPanelType::Coverage,
            'title' => __('plugins.panels.coverage.title'),
            'rows' => $rows,
            'emptyText' => __('plugins.panels.coverage.empty'),
        ]);
    }

    /**
     * A line of the code in the group, with its detail.
     */
    private function rowOf(string $group, string $code, string $detail): CheckPanelRowData
    {
        $label = $this->labelOf($group, $code);

        return CheckPanelRowData::from([
            'label' => $label,
            'detail' => $detail,
        ]);
    }

    /**
     * The words of the code in the group of the language file; the code itself when the file does not know it.
     */
    private function labelOf(string $group, string $code): string
    {
        $key = "plugins.{$group}.{$code}";
        $isKnown = preg_match(self::CODE_PATTERN, $code) === 1 && $this->translator->has($key);

        if ($isKnown) {
            return (string) $this->translator->get($key);
        }

        return $code;
    }
}
