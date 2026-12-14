<?php

declare(strict_types=1);

namespace Domain\Scripts\Resources;

use App\Casts\OptionCast;
use App\Engine\Data\JournalResource;
use App\Http\Pages\Contracts\ActionNotice;
use App\Http\Pages\Contracts\CreatedNotice;
use Override;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A script as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ScriptResource extends JournalResource implements ActionNotice, CreatedNotice
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $name
     * @param  string  $source
     * @param  Option<string>  $workingCopy  the text being edited; none before anything was typed
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $name,
        public readonly string $source,
        #[WithCastAndTransformer(OptionCast::class)]
        public readonly Option $workingCopy,
    ) {}

    /**
     * The notice that says the script is saved.
     */
    #[Override]
    public function actionNotice(): string
    {
        return __('scripts.resource.action_notice', ['name' => $this->name]);
    }

    /**
     * What the user reads once the script is created.
     */
    #[Override]
    public function createdNotice(): string
    {
        return __('scripts.resource.created_notice');
    }
}
