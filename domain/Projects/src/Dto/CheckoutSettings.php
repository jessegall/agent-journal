<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Docker\Dto\EnvironmentVariableBag;

/**
 * Whose Git settings a repository gets for a checkout, and which others it keeps.
 */
final class CheckoutSettings extends JournalDto
{
    /**
     * @param  string  $checkoutId
     * @param  bool  $isNew  whether what stands there under its name was not written by the journal
     * @param  list<string>  $checkoutIds  every checkout that has settings in the repository; those of others go after a day
     */
    public function __construct(
        public readonly string $checkoutId,
        public readonly bool $isNew,
        public readonly array $checkoutIds,
    ) {}

    /**
     * What the checkout script reads.
     */
    public function environment(): EnvironmentVariableBag
    {
        $newness = $this->isNew ? 'yes' : 'no';

        return new EnvironmentVariableBag()
            ->with('CHECKOUT', $this->checkoutId)
            ->with('CHECKOUTS', implode("\n", $this->checkoutIds))
            ->with('IS_NEW', $newness);
    }
}
