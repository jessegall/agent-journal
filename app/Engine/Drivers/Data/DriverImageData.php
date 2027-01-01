<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Docker\Dto\SealPaths;
use App\Engine\Docker\ImageSealReader;
use App\Engine\Drivers\Enums\ImageResumeBlock;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\WithCast;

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
     * @param  Option<string>  $sealDigest  the digest the image's protected files have to have
     * @param  Option<SealPaths>  $sealPaths  the paths that digest was read from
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
        public readonly Option $sealDigest = new None(),
        #[WithCast(OptionCast::class, SealPaths::class)]
        public readonly Option $sealPaths = new None(),
    ) {}

    /**
     * Whether this is the image of a selection without the digest its protected files have to have.
     */
    public function lacksSeal(): bool
    {
        return $this->selectionDigest->isDefined() && ($this->sealDigest->isEmpty() || $this->isSealedAnotherWay());
    }

    /**
     * Whether the seal was read in a way the journal no longer reads.
     */
    private function isSealedAnotherWay(): bool
    {
        return $this->sealPaths
            ->filter(static fn (SealPaths $paths): bool => $paths->reading !== ImageSealReader::READING)
            ->isDefined();
    }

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
