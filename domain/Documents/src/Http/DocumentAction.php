<?php

declare(strict_types=1);

namespace Domain\Documents\Http;

use App\Engine\Domains\Concerns\ComparesSelf;
use Domain\Documents\Enums\DocumentStatus;

/**
 * The action that moves a document to its other status: Settle or Reopen.
 */
enum DocumentAction: string
{
    use ComparesSelf;
    case Settle = 'settle';
    case Reopen = 'reopen';

    /**
     * The action a document in this status offers.
     */
    public static function offeredFor(DocumentStatus $status): self
    {
        return match ($status) {
            DocumentStatus::Open => self::Settle,
            DocumentStatus::Settled => self::Reopen,
        };
    }

    /**
     * The action's word on its button.
     */
    public function label(): string
    {
        return match ($this) {
            self::Settle => __('documents.action.label.settle'),
            self::Reopen => __('documents.action.label.reopen'),
        };
    }

    /**
     * The status the action moves the document to.
     */
    public function status(): DocumentStatus
    {
        return match ($this) {
            self::Settle => DocumentStatus::Settled,
            self::Reopen => DocumentStatus::Open,
        };
    }
}
