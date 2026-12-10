<?php

declare(strict_types=1);

namespace App\Agents\Models\Concerns;

use App\Agents\Data\AgentProjectChoiceData;
use App\Models\Support\Accessor;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * @deprecated
 */
trait HasProjectChoice
{
    /** @return Attribute<AgentProjectChoiceData, never> */
    protected function projectChoice(): Attribute
    {
        return Accessor::get(fn () => new AgentProjectChoiceData($this->project_id, $this->mode));
    }
}
