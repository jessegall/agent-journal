<?php

declare(strict_types=1);

namespace Tests\Engine\Sessions;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\RecordDriverImage\RecordDriverImageCommand;
use App\Engine\Sessions\Dto\ImageChange;
use App\Engine\Sessions\Enums\DriverImageStatus;
use App\Engine\Sessions\Enums\ImageOperation;
use App\Engine\Sessions\Events\DriverImageHeld;
use App\Engine\Sessions\Events\DriverImagePublished;
use App\Engine\Sessions\Events\DriverImageRemoved;
use App\Engine\Sessions\Events\DriverImageReserved;
use App\Engine\Sessions\Events\DriverImageRetired;
use App\Engine\Sessions\Exceptions\DriverImageRefused;
use App\Engine\Sessions\Models\AgentSession;
use App\Engine\Sessions\Models\DriverImage;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordDriverImageCommand::class)]
final class RecordDriverImageTest extends EngineTestCase
{
    private const string KEY = 'a3f1c0de00000000000000000000000000000000000000000000000000000001';

    private ImageChange $change;

    public function test_two_reservations_of_one_key_leave_one_published_winner(): void
    {
        $this->record(ImageOperation::Reserve, 'journal-image-1', 'owner-1');
        $this->record(ImageOperation::Reserve, 'journal-image-2', 'owner-2');

        $this->recordEvents();

        $first = $this->record(ImageOperation::Publish, 'journal-image-1', 'owner-1');
        $second = $this->record(ImageOperation::Publish, 'journal-image-2', 'owner-2');

        $statuses = DriverImage::query()->pluck('status', 'private_tag')->map->value->sortKeys()->all();

        $this->assertSame($first->id, $second->id);

        $this->assertSame([
            'journal-image-1' => 'published',
            'journal-image-2' => 'retired',
        ], $statuses);

        $this->assertRaisedTimes(DriverImagePublished::class, 1);
        $this->assertRaisedTimes(DriverImageRetired::class, 1);
    }

    public function test_the_owner_renews_its_reservation(): void
    {
        $this->recordEvents();

        $first = $this->record(ImageOperation::Reserve, 'journal-image-1', 'owner-1');

        $this->travel(5)->minutes();

        $renewed = $this->record(ImageOperation::Reserve, 'journal-image-1', 'owner-1');

        $this->assertSame($first->id, $renewed->id);
        $this->assertRaisedTimes(DriverImageReserved::class, 2);
    }

    public function test_another_owner_is_refused(): void
    {
        $this->record(ImageOperation::Reserve, 'journal-image-1', 'owner-1');

        $this->assertThrows(
            fn () => $this->record(ImageOperation::Publish, 'journal-image-1', 'owner-2'),
            DriverImageRefused::class,
        );
    }

    public function test_an_owner_whose_reservation_ran_out_is_refused(): void
    {
        $this->record(ImageOperation::Reserve, 'journal-image-1', 'owner-1');

        $this->travel(2)->hours();

        $this->assertThrows(
            fn () => $this->record(ImageOperation::Publish, 'journal-image-1', 'owner-1'),
            DriverImageRefused::class,
        );
    }

    public function test_a_change_under_an_older_generation_is_refused(): void
    {
        $this->record(ImageOperation::Reserve, 'journal-image-1', 'owner-1', 2);

        $this->assertThrows(
            fn () => $this->record(ImageOperation::Publish, 'journal-image-1', 'owner-1', 1),
            DriverImageRefused::class,
        );
    }

    public function test_a_use_holds_a_published_image_once_and_is_let_go(): void
    {
        // What builds the images agents start on asks Docker.
        Queue::fake();

        $this->record(ImageOperation::Reserve, 'journal-image-1', 'owner-1');
        $this->record(ImageOperation::Publish, 'journal-image-1', 'owner-1');

        $this->recordEvents();

        $this->record(ImageOperation::Hold, 'journal-image-1', 'owner-1', useKey: 'run-1');

        $image = $this->record(ImageOperation::Hold, 'journal-image-1', 'owner-1', useKey: 'run-1');

        $this->assertSame(1, $image->countUses());
        $this->assertRaised(DriverImageHeld::class);

        $released = $this->record(ImageOperation::Release, 'journal-image-1', 'owner-1', useKey: 'run-1');

        $this->assertSame(0, $released->countUses());
    }

    public function test_a_hold_that_ran_out_is_deleted_with_the_next_hold(): void
    {
        // What builds the images agents start on asks Docker.
        Queue::fake();

        $this->record(ImageOperation::Reserve, 'journal-image-1', 'owner-1');
        $this->record(ImageOperation::Publish, 'journal-image-1', 'owner-1');
        $this->record(ImageOperation::Hold, 'journal-image-1', 'owner-1', useKey: 'run-1');

        $this->travel(2)->hours();

        $this->record(ImageOperation::Hold, 'journal-image-1', 'owner-1', useKey: 'run-2');
        $image = $this->record(ImageOperation::Hold, 'journal-image-1', 'owner-1', useKey: 'run-3');

        $this->assertSame(['run-2', 'run-3'], $image->uses()->orderBy('id')->pluck('reservation_key')->all());
    }

    public function test_a_removed_image_is_stamped(): void
    {
        $this->record(ImageOperation::Reserve, 'journal-image-1', 'owner-1');
        $this->record(ImageOperation::Retire, 'journal-image-1', 'owner-1');

        $this->recordEvents();

        $image = $this->record(ImageOperation::StampRemoval, 'journal-image-1', 'owner-1');

        $this->assertSame(DriverImageStatus::Removed, $image->status);
        $this->assertTrue($image->removed_at->isDefined());
        $this->assertRaised(DriverImageRemoved::class);
    }

    public function test_a_session_keeps_its_image_receipt_through_the_database(): void
    {
        $receipt = DriverImageData::from([
            'selectionDigest' => 'sel',
            'providerDigest' => 'prov',
            'machine' => 'machine-1',
            'platform' => 'linux/arm64',
            'imageDigest' => 'sha256:d9e8',
            'proofDigest' => 'proof',
            'commands' => ['rg', 'fd'],
        ]);

        $this->recordSession($this->actor(), StreamJsonDriver::class, 'session-one', new Some($receipt));

        $read = AgentSession::query()->firstOrFail();

        $this->assertSame($receipt->toArray(), $read->driver_image->get()->toArray());
    }

    public function test_a_session_from_before_has_no_receipt(): void
    {
        $this->recordSession($this->actor(), StreamJsonDriver::class, 'session-one', None::create());

        $this->assertTrue(AgentSession::query()->firstOrFail()->driver_image->isEmpty());
    }

    /**
     * Records one change by the owner, under the generation, for the use.
     */
    private function record(
        ImageOperation $operation,
        string $tag,
        string $owner,
        int $generation = 1,
        string|null $useKey = null,
    ): DriverImage {
        $change = ImageChange::builder()
            ->operation($operation)
            ->installation('installation-1')
            ->machine('machine-1')
            ->platform('linux/arm64')
            ->key(self::KEY)
            ->tag($tag)
            ->generation($generation)
            ->ownerHash(hash('sha256', $owner))
            ->expiresAt(CarbonImmutable::now()->addHour())
            ->imageDigest('sha256:'.$tag)
            ->useKey(Option::fromValue($useKey))
            ->build();

        $this->change = $change;

        $this->dispatch(new RecordDriverImageCommand($change));

        return DriverImage::query()->withTag($tag)->option()->map($this->winnerFor(...))->get();
    }

    /**
     * The image the inventory gives for the tag: the winner of its key when it lost, else itself.
     */
    private function winnerFor(DriverImage $image): DriverImage
    {
        if ($image->status->is(DriverImageStatus::Retired)) {
            return DriverImage::query()->winnerFor($this->change)->option()->getOrElse($image);
        }

        return $image;
    }
}
