<?php

declare(strict_types=1);

namespace Domain\Profiles\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\NumberAllocator;
use App\Engine\Domains\RequiredText;
use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Events\ProfileCreated;
use Domain\Profiles\Events\ProfileDeleted;
use Domain\Profiles\Events\ProfileUpdated;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Http\ProfileEditForm;
use Domain\Profiles\Resources\ProfileResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Optional;

/**
 * The settings an agent starts with: which program and model it runs on, and the brief it starts from. The root of the Profiles domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property int $number
 * @property string $name
 * @property string $program
 * @property string $model
 * @property string $brief
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_coordinator
 *
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> coordinatorFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestNumberFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('profiles')]
final class Profile extends RootModel implements ListedRecord, ReadableRecord
{
    use MatchesWords;

    /**
     * The name of the profile the journal ships as the default, chosen first on the New chat page.
     */
    public const string DEFAULT_NAME = 'Coordinator';

    protected const string WORDS_COLUMN = 'name';

    private const int NAME_MAX_LENGTH = 120;

    private const string READER_PROGRAM = 'Program';

    private const string READER_MODEL = 'Model';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_coordinator' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_coordinator' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new profile with the next profile number.
     */
    public static function create(Actor $actor, CreateProfileData $data): self
    {
        $label = trim($data->name);
        self::assertValidName($label);

        $profile = new self();
        $profile->actor_id = $actor->getKey();
        $profile->number = NumberAllocator::of(self::class)->next();
        $profile->name = $label;
        $profile->program = $data->program;
        $profile->model = $data->model;
        $profile->brief = $data->brief;
        $profile->is_coordinator = $data->isCoordinator;
        $profile->save();
        $profile->raise(new ProfileCreated($profile->id, $profile->number));

        return $profile;
    }

    // ----------[ Mutations ]----------

    /**
     * Changes the profile by the given values and raises its update event.
     */
    public function updateWith(UpdateProfileData $data): void
    {
        if (! $data->name instanceof Optional) {
            $this->name = trim($data->name);
            self::assertValidName($this->name);
        }

        if (! $data->program instanceof Optional) {
            $this->program = $data->program;
        }

        if (! $data->model instanceof Optional) {
            $this->model = $data->model;
        }

        if (! $data->brief instanceof Optional) {
            $this->brief = $data->brief;
        }

        $this->save();
        $this->raise(new ProfileUpdated($this->id, $this->number));
    }

    public function delete(): bool
    {
        $deleted = (bool) parent::delete();
        $this->raise(new ProfileDeleted($this->id, $this->number));

        return $deleted;
    }

    // ----------[ Getters ]----------

    public function asResource(): ProfileResource
    {
        return ProfileResource::from($this);
    }

    /**
     * The profile with its program, its model and its brief.
     */
    public function toRecordReader(): RecordReaderData
    {
        $form = ProfileEditForm::of($this->asResource());

        return RecordReaderData::titled($this->name)
            ->withMeta("Profile {$this->number}")
            ->withField(self::READER_PROGRAM, $this->program)
            ->withField(self::READER_MODEL, $this->model)
            ->withMarkdownBody($this->brief)
            ->withPrimaryFormAction(ProfileEditForm::LABEL, $form);
    }

    /**
     * A profile as an item of the profiles list, with its number and name.
     */
    public function toListItem(): ListPageItemData
    {
        $href = route('profiles.show', $this->id);

        return ListPageItemData::of($this->id, $this->name, Icon::Profiles, $href)
            ->withLine("{$this->program} · {$this->model}");
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a name that is empty or too long.
     */
    private static function assertValidName(string $value): void
    {
        RequiredText::assertFits($value, self::NAME_MAX_LENGTH, ProfileRefused::invalidName(...));
    }

    // ----------[ Internals ]----------

    /**
     * Orders the profiles by number, newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestNumberFirst(Builder $query): void
    {
        $query->orderByDesc('number');
    }

    // ----------[ Scopes ]----------

    /**
     * Puts the coordinator, the main agent's profile, before every other profile.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function coordinatorFirst(Builder $query): void
    {
        $query->orderByDesc('is_coordinator');
    }

    /**
     * Keeps the profile of the name.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function named(Builder $query, string $name): void
    {
        $query->where('name', $name);
    }
}
