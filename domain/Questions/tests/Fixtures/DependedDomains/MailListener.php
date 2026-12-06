<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Fixtures\DependedDomains;

use App\Domains\Attributes\DependsOn;
use Tests\Fixtures\Domains\Optional\Mail\MailDomain;

/**
 * A listener that depends on a domain the journal does not install.
 */
#[DependsOn(MailDomain::class)]
final class MailListener {}
