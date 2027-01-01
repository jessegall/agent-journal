<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Illuminate\Support\Str;

/**
 * What a machine is called, in the one form names are compared in: up to the first dot, as a network adds to it.
 */
final class MachineName extends JournalDto
{
    public readonly string $value;

    public function __construct(string $given)
    {
        $this->value = Str::before(Str::lower($given), '.');
    }

    /**
     * Whether the two name one machine; any machine while either name is unknown.
     *
     * @param  Option<string>  $one
     * @param  Option<string>  $other
     * @return bool
     */
    public static function areSame(Option $one, Option $other): bool
    {
        foreach ($one as $first) {
            foreach ($other as $second) {
                return new self($first)->value === new self($second)->value;
            }
        }

        return true;
    }
}
