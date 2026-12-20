<?php

declare(strict_types=1);

namespace Domain\Chat\Attributes;

use App\Http\Dialogs\Enums\DialogHeight;
use Attribute;

/**
 * Says how high the dialog of a mark opens; one that does not say it opens low, for a few facts.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class OpensAtHeight
{
    public function __construct(public DialogHeight $height) {}
}
