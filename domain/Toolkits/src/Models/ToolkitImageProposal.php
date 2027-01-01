<?php

declare(strict_types=1);

namespace Domain\Toolkits\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Dto\ImageProposalDraft;
use Domain\Toolkits\Enums\ImageProposalStatus;
use Domain\Toolkits\Events\ToolkitImageProposalDecided;
use Domain\Toolkits\Events\ToolkitImageProposalEvent;
use Domain\Toolkits\Events\ToolkitImageProposalReplaced;
use Domain\Toolkits\Events\ToolkitImageProposed;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\Concerns\Api\ToolkitImageProposalRelationApi;
use Domain\Toolkits\Resources\ToolkitImageProposalResource;
use Domain\Toolkits\Support\DockerfileLines;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use Spatie\LaravelData\Optional;

/**
 * A tool of Dockerfile lines an agent wants in an image. The lines are in no image until a user approves them.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $image_id
 * @property string $name
 * @property ClearableOption<string> $toolkit_key
 * @property string $lines
 * @property string $check
 * @property string $reason
 * @property ClearableOption<string> $approved_lines
 * @property string $digest
 * @property ImageProposalStatus $status
 * @property ClearableOption<string> $answer
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_stored
 * @property-read ToolkitImage $image
 *
 * @method static \App\Engine\Domains\ModelQuery<static> approvable()
 * @method static \App\Engine\Domains\ModelQuery<static> approvedWithLines(string $lines)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forImage(string $imageId)
 * @method static \App\Engine\Domains\ModelQuery<static> forTool(string $imageId, \Domain\Toolkits\Data\CustomToolData $tool)
 * @method static \App\Engine\Domains\ModelQuery<static> holding(string $lines)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> unapproved()
 * @method static \App\Engine\Domains\ModelQuery<static> waiting()
 *
 * @mixin \Eloquent
 */
#[Table('toolkit_image_proposals')]
#[ReloadSignal(ToolkitImageProposalEvent::class)]
final class ToolkitImageProposal extends RootModel
{
    use BelongsToOneActor;
    use ToolkitImageProposalRelationApi;

    /**
     * The most proposals of one agent that wait at the same time.
     */
    public const int WAITING_LIMIT = 5;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => ImageProposalStatus::Waiting];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'toolkit_key' => ClearableOption::class,
            'approved_lines' => ClearableOption::class,
            'status' => ImageProposalStatus::class,
            'answer' => ClearableOption::class,
            'is_stored' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The proposal of the agent, which replaces its waiting one for the same tool of the image; refused while too many
     * of its proposals wait.
     */
    public static function create(Actor $actor, ImageProposalDraft $draft): self
    {
        foreach (DockerfileLines::refusedIn($draft->tool->lines) as $instruction) {
            throw ToolkitRefused::instruction($instruction);
        }

        $ofTool = self::query()->forActor($actor)->waiting()->forTool($draft->imageId, $draft->tool);

        foreach ($ofTool->get() as $earlier) {
            $earlier->replace();
        }

        if (self::query()->forActor($actor)->waiting()->count() >= self::WAITING_LIMIT) {
            throw ToolkitRefused::tooManyProposals(self::WAITING_LIMIT);
        }

        return self::written($actor, $draft);
    }

    /**
     * A new proposal of the draft, written to the database.
     */
    private static function written(Actor $actor, ImageProposalDraft $draft): self
    {
        $proposal = new self();

        $proposal->setActor($actor);

        $proposal->image_id = $draft->imageId;
        $proposal->reason = $draft->reason;
        $proposal->approved_lines = $draft->approvedLines;
        $proposal->digest = $draft->digest;
        $proposal->is_stored = $draft->isStored;
        $proposal->name = $draft->tool->name;
        $proposal->toolkit_key = $draft->tool->toolkitKey();
        $proposal->lines = $draft->tool->lines;
        $proposal->check = $draft->tool->check;

        $proposal->save();

        $proposal->raise(new ToolkitImageProposed($proposal->id));

        return $proposal;
    }

    /**
     * The proposal of lines that are stored already: the one that waits or was refused for the same lines of the
     * image, or else a new one, whatever the number that waits.
     */
    public static function createStored(Actor $actor, ImageProposalDraft $draft): self
    {
        $asked = self::query()->forTool($draft->imageId, $draft->tool)->holding($draft->tool->lines)->unapproved();

        return $asked->option()->getOrCall(static fn (): self => self::written($actor, $draft));
    }

    // ----------[ Mutations ]----------

    /**
     * Ends the proposal as approved by a user.
     */
    public function approve(Actor $actor): void
    {
        $this->assertDecidedByUser($actor);

        if (! $this->isApprovable()) {
            throw ToolkitRefused::proposalDecided();
        }

        $this->status = ImageProposalStatus::Approved;

        $this->save();

        $this->raise(new ToolkitImageProposalDecided($this->id, $this->actor_id));
    }

    /**
     * Ends the proposal as refused, with the reason when the user gave one.
     *
     * @param  Actor  $actor
     * @param  Option<string>  $why
     */
    public function decline(Actor $actor, Option $why = new None()): void
    {
        $this->assertDecidedByUser($actor);

        $this->answer = $why;

        $this->end(ImageProposalStatus::Declined);

        $this->raise(new ToolkitImageProposalDecided($this->id, $this->actor_id));
    }

    // ----------[ Relations ]----------

    /**
     * The image the tool is meant for.
     *
     * @return BelongsTo<ToolkitImage, $this>
     */
    public function image(): BelongsTo
    {
        return $this->belongsTo(ToolkitImage::class, 'image_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether a user still has to decide.
     */
    public function isWaiting(): bool
    {
        return $this->status->is(ImageProposalStatus::Waiting);
    }

    /**
     * Whether a user can still approve it: it waits, or it is of stored lines that were refused, which have no other
     * way to be asked again.
     */
    public function isApprovable(): bool
    {
        return $this->isWaiting() || ($this->is_stored && $this->status->is(ImageProposalStatus::Declined));
    }

    // ----------[ Getters ]----------

    /**
     * The tool as it is saved once it is approved.
     */
    public function tool(): CustomToolData
    {
        $toolkit = $this->toolkit_key->getOrElse(new Optional());

        return CustomToolData::new($this->name, $this->lines, $this->check, $toolkit);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ToolkitImageProposalResource
    {
        return ToolkitImageProposalResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a proposal that was decided or replaced already.
     */
    public function assertWaiting(): void
    {
        if (! $this->isWaiting()) {
            throw ToolkitRefused::proposalDecided();
        }
    }

    /**
     * Refuses a decision of anyone but a user.
     *
     * @param  Actor  $actor
     * @return void
     *
     * @throws ToolkitRefused
     */
    private function assertDecidedByUser(Actor $actor): void
    {
        if (! new UserActorType()->includes($actor)) {
            throw ToolkitRefused::needsApproval();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Takes the waiting proposal out of the running for a later one.
     */
    private function replace(): void
    {
        $this->end(ImageProposalStatus::Replaced);

        $this->raise(new ToolkitImageProposalReplaced($this->id));
    }

    /**
     * Gives the waiting proposal its outcome.
     */
    private function end(ImageProposalStatus $outcome): void
    {
        $this->assertWaiting();

        $this->status = $outcome;

        $this->save();
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the proposals a user still has to decide.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function waiting(Builder $query): void
    {
        $query->where('status', ImageProposalStatus::Waiting);
    }

    /**
     * Limits the query to the proposals a user can still approve.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function approvable(Builder $query): void
    {
        $query->where(static function (Builder $open): void {
            $open->where('status', ImageProposalStatus::Waiting)->orWhere(static function (Builder $stored): void {
                $stored->where('is_stored', true)->where('status', ImageProposalStatus::Declined);
            });
        });
    }

    /**
     * Limits the query to the proposals for the image.
     *
     *
     * @param  Builder<self>  $query
     * @param  string  $imageId
     */
    #[Scope]
    protected function forImage(Builder $query, string $imageId): void
    {
        $query->where('image_id', $imageId);
    }

    /**
     * Limits the query to the proposals of exactly these lines.
     *
     *
     * @param  Builder<self>  $query
     * @param  string  $lines
     */
    #[Scope]
    protected function holding(Builder $query, string $lines): void
    {
        $query->where('lines', $lines);
    }

    /**
     * Limits the query to the proposals that wait or were refused.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unapproved(Builder $query): void
    {
        $query->whereIn('status', [ImageProposalStatus::Waiting, ImageProposalStatus::Declined]);
    }

    /**
     * Limits the query to the approved proposals of exactly these lines.
     *
     *
     * @param  Builder<self>  $query
     * @param  string  $lines
     */
    #[Scope]
    protected function approvedWithLines(Builder $query, string $lines): void
    {
        $query->where('status', ImageProposalStatus::Approved)->holding($lines);
    }

    /**
     * Limits the query to the proposals of the same tool of the image: the toolkit it changes, or else its name.
     *
     * @param  Builder<self>  $query
     * @param  string  $imageId
     * @param  CustomToolData  $tool
     */
    #[Scope]
    protected function forTool(Builder $query, string $imageId, CustomToolData $tool): void
    {
        $query->forImage($imageId);

        foreach ($tool->toolkitKey() as $key) {
            $query->where('toolkit_key', $key);

            return;
        }

        $query->whereNull('toolkit_key')->where('name', $tool->name);
    }
}
