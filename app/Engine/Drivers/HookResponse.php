<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Drivers\Enums\HookDecision;
use PhpOption\None;
use PhpOption\Option;

/**
 * The journal's answer to a hook call, with its reason and the context lines the program reads with it.
 */
final readonly class HookResponse
{
    /**
     * @param  Option<string>  $reason
     */
    public function __construct(public HookDecision $decision, public Option $reason, public string $context = '') {}

    /**
     * An answer that neither allows nor denies, with the context lines the program reads.
     */
    public static function neutral(string $context = ''): self
    {
        return new self(HookDecision::Neutral, None::create(), $context);
    }
}
