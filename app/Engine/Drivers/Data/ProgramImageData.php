<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Data;

use App\Engine\Data\JournalData;

/**
 * The receipt a session or a run keeps of the image it ran on: the selection and provider it came from, the machine
 * and platform, the image's digest and the proof of its checks, and the programs it offered. An empty selection and
 * proof mean the provider image alone.
 */
final class ProgramImageData extends JournalData
{
    /**
     * @param  string  $selectionDigest
     * @param  string  $providerDigest
     * @param  string  $machine
     * @param  string  $platform
     * @param  string  $imageDigest
     * @param  string  $proofDigest
     * @param  list<string>  $programs  the command names the image offered
     */
    public function __construct(
        public readonly string $selectionDigest,
        public readonly string $providerDigest,
        public readonly string $machine,
        public readonly string $platform,
        public readonly string $imageDigest,
        public readonly string $proofDigest,
        public readonly array $programs,
    ) {}
}
