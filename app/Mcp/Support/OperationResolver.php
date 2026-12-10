<?php

declare(strict_types=1);

namespace App\Mcp\Support;

use App\Mcp\Exceptions\OperationUnavailable;
use App\Resolvers\Shell\ShellReceiptResolver;
use App\Shell\Models\ShellReceipt;
use App\Support\RecordedWrite;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use PhpOption\Option;

/**
 * @extends AbstractResolver<RecordedWrite>
 *
 * @deprecated
 */
final class OperationResolver extends AbstractResolver
{
    /**
     * @param  ShellReceiptResolver<Option<ShellReceipt>>  $receipt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private readonly ShellReceiptResolver $receipt,

        // ----------[ Dependencies ]----------

        private readonly string $requestKey,

    ) {}

    /**
     * The resolver of the write sent under this request key.
     */
    public static function of(string $requestKey): self
    {
        $selection = new OperationSelection($requestKey);
        $context = ResolverContext::of(['page' => $selection]);
        $readers = ResolverFactory::readersFor(self::class, $context);

        /** @var ShellReceiptResolver<Option<ShellReceipt>> $receipt */
        $receipt = $readers['receipt'];

        return new self($receipt, $requestKey);
    }

    /**
     * @throws OperationUnavailable
     */
    protected function resolveValue(): RecordedWrite
    {
        $found = $this->receipt->withContractMajor(ShellReceipt::CONTRACT_MAJOR)->withRequestKey($this->requestKey)->newestCreatedFirst()->resolve();

        if ($found->isEmpty()) {
            throw OperationUnavailable::for($this->requestKey);
        }

        return $found->get()->toOperation;
    }
}
