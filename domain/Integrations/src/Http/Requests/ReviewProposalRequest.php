<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * Starting the review of one proposed integration.
 */
#[Scoped]
final class ReviewProposalRequest extends IntegrationProposalRequest {}
