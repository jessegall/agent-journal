<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models\Concerns;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * The design system version a record is drawn with.
 */
trait HasSystemTie
{
    /**
     * The design system version it is drawn with as one text; none for one without.
     *
     * @return Option<string>
     */
    public function systemTie(): Option
    {
        $system = $this->getAttribute('system_artifact_id');

        if ($system === null) {
            return new None();
        }

        return new Some("{$system}@{$this->getAttribute('system_version')}");
    }
}
