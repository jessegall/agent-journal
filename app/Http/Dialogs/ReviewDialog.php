<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Http\Attributes\DialogComponent;
use App\Http\Dialogs\Contracts\PageDialog;

/**
 * Shows what publishing would change, before it happens.
 */
#[DialogComponent('components/publishing/PublicationReviewDialog')]
abstract readonly class ReviewDialog implements PageDialog {}
