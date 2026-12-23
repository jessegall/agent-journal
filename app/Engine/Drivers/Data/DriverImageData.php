<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Enums\ImageResumeBlock;
use App\Engine\Options\Option;

/**
 * The receipt a session or a run keeps of the image it ran on: the selection and provider it came from, the machine
 * and platform, the image's digest and the proof of its checks, and the commands it offered. An empty selection and
 * proof that are none mean the provider image alone.
 */
final class DriverImageData extends JournalData
{
    /**
     * @param  string  $providerDigest
     * @param  string  $machine
     * @param  string  $platform
     * @param  string  $imageDigest
     * @param  list<string>  $commands  the command names the image offered
     * @param  Option<string>  $selectionDigest  none for the provider image alone
     * @param  Option<string>  $proofDigest  none for the provider image alone
     * @param  ImageResumeBlock  $resumeBlock  why the agent kept using this image
     */
    public function __construct(
        public readonly string $providerDigest,
        public readonly string $machine,
        public readonly string $platform,
        public readonly string $imageDigest,
        public readonly array $commands,
        public readonly Option $selectionDigest,
        public readonly Option $proofDigest,
        public readonly ImageResumeBlock $resumeBlock = ImageResumeBlock::None,
    ) {}

    /**
     * Whether the receipts name the same image bytes.
     */
    public function hasSameImageAs(self $other): bool
    {
        return $this->imageDigest === $other->imageDigest;
    }

    /**
     * The receipt of the image kept for this conversation, with the reason it stayed.
     */
    public function withResumeBlock(ImageResumeBlock $reason): self
    {
        return clone ($this, ['resumeBlock' => $reason]);
    }
}
