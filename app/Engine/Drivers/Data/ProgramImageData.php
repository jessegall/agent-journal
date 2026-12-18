<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The receipt a session or a run keeps of the image it ran on: the selection and provider it came from, the machine
 * and platform, the image's digest and the proof of its checks, and the programs it offered. An empty selection and
 * proof that are none mean the provider image alone.
 */
final class ProgramImageData extends JournalData
{
    /**
     * @param  string  $providerDigest
     * @param  string  $machine
     * @param  string  $platform
     * @param  string  $imageDigest
     * @param  list<string>  $programs  the command names the image offered
     * @param  Option<string>  $selectionDigest  none for the provider image alone
     * @param  Option<string>  $proofDigest  none for the provider image alone
     */
    public function __construct(
        public readonly string $providerDigest,
        public readonly string $machine,
        public readonly string $platform,
        public readonly string $imageDigest,
        public readonly array $programs,
        public readonly Option $selectionDigest = new None(),
        public readonly Option $proofDigest = new None(),
    ) {}
}
