<?php

declare(strict_types=1);

namespace Domain\Documents\Models\Concerns;

use App\Support\Eloquent\Accessor;
use Domain\Documents\Dtos\PublicationText;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasPublicationText
{
    /** @return Attribute<PublicationText, never> */
    protected function publicationText(): Attribute
    {
        return Accessor::get(fn () => new PublicationText($this->title, $this->abstract, $this->body));
    }
}
