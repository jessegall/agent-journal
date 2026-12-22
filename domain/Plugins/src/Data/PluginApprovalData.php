<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an approval of a release is sent with: the address and the digest of the copy that is reviewed.
 */
#[TypeScript]
final class PluginApprovalData extends JournalData
{
    public function __construct(public readonly string $href, public readonly string $digest) {}
}
