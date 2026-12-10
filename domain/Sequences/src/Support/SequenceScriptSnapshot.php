<?php

declare(strict_types=1);

namespace Domain\Sequences\Support;

use Domain\Scripts\Data\ScriptSource;
use Domain\Scripts\Models\ScriptTemplate;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Data\SequenceStepScriptPair;
use Domain\Sequences\Exceptions\SequenceRunInvalid;
use Illuminate\Support\Collection;

/**
 * @deprecated
 */
final readonly class SequenceScriptSnapshot
{
    /**
     * @param  list<SequenceStepData>  $steps
     * @param  Collection<int, ScriptTemplate>  $templates
     * @return list<SequenceStepScriptPair>
     */
    public function capture(array $steps, Collection $templates): array
    {
        $sources = $templates->mapWithKeys(
            fn (ScriptTemplate $template) => [$template->id => $template->script_source],
        );

        return array_map(fn (SequenceStepData $step) => SequenceStepScriptPair::from([
            'condition' => $this->source($sources, $step->conditionScript),
            'action' => $this->source($sources, $step->actionScript),
        ]), $steps);
    }

    /** @param Collection<string, ScriptSource> $sources */
    private function source(Collection $sources, string|null $id = null): ScriptSource|null
    {
        if ($id === null) {
            return null;
        }

        return $sources[$id] ?? throw SequenceRunInvalid::script();
    }
}
