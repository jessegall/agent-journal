<?php

declare(strict_types=1);

namespace Domain\Rules\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Domain\Rules\Enums\RuleStatus;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A rule as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class RuleResource extends JournalResource implements ActionNotice, CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  int  $number
     * @param  string  $text
     * @param  RuleStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly RuleStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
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
