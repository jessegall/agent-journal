<?php

declare(strict_types=1);

namespace Tests\Fixtures\ScriptWords;

use App\Engine\Domains\Attributes\Registers;

/**
 * A second domain that names a word the first names too.
 */
#[Registers(extensions: [SharedKeyword::class])]
final readonly class OrchardDomain
{}
