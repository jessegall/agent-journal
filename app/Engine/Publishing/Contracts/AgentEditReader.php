<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

use App\Engine\Options\Option;
use App\Engine\Publishing;
use App\Engine\Publishing\Dto\EditedText;
use Closure;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads which texts of the agents' files an agent wrote or removed last, which wait for a user's review before they
 * publish by themselves.
 */
#[Bind(Publishing\AgentEditReader::class)]
interface AgentEditReader
{
    /**
     * The texts a version that publishes by itself gives, by key: each current text, but the published one where an
     * agent changed it last and none where an agent added it, then the published text of each key an agent removed.
     *
     * @param  array<string, EditedText>  $current
     * @param  Closure(string): Option<string>  $published
     * @return array<string, string>
     */
    public function textsGiven(array $current, Closure $published): array;
}
