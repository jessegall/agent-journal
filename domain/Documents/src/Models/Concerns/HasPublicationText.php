<?php

declare(strict_types=1);

namespace Domain\Documents\Models\Concerns;

use App\Models\Support\Accessor;
use Domain\Documents\Dtos\PublicationText;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * @deprecated
 */
trait HasPublicationText
{
    /** @return Attribute<PublicationText, never> */
    protected function publicationText(): Attribute
    {
        return Accessor::get(fn () => new PublicationText($this->title, $this->abstract, $this->body));
    }
}
