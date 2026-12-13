<?php

declare(strict_types=1);

namespace Domain\Rules\Resources;

use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Rules\Enums\RuleStatus;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A rule as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class RuleResource extends JournalResource implements ActionNotice, CreatedNotice
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly RuleStatus $status,
    ) {}

    /**
     * What the user reads once the rule is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('rules.resource.created_notice', ['number' => $this->number]);
    }

    /**
     * The notice that says where the rule now stands.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('rules.resource.action_notice', ['number' => $this->number, 'label' => $this->status->label()]);
    }
}
