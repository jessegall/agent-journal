<?php

declare(strict_types=1);

namespace Tests\Everything\Inputs;

/**
 * Puts a record of the full database in each open part of an address.
 */
final readonly class AddressFiller
{
    public function __construct(private RecordFinder $records) {}

    /**
     * The address with its parts filled in, and the parts for which there is no record.
     *
     * @param  string  $address
     * @return array{string, list<string>}
     */
    public function fill(string $address): array
    {
        $filled = $address;
        $missing = [];

        preg_match_all('/\{\w+\??\}/', $address, $parts, PREG_OFFSET_CAPTURE);

        foreach ($parts[0] as [$part, $start]) {
            $value = $this->records->valueAt(substr($address, 0, $start + strlen($part)), $address);

            if ($value->isEmpty() && ! str_ends_with($part, '?}')) {
                $missing[] = $part;
            }

            $filled = str_replace($part, $value->getOrElse(''), $filled);
        }

        return ['/'.ltrim($filled, '/'), $missing];
    }
}
