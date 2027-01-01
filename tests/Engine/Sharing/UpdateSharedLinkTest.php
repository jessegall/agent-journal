<?php

declare(strict_types=1);

namespace Tests\Engine\Sharing;

use App\Engine\Options\Some;
use App\Engine\Records\Data\SharedLinkReceiptData;
use App\Engine\Records\Exceptions\SharedPageRefused;
use App\Engine\Records\Models\SharedCopy;
use App\Engine\Records\Models\SharedLink;
use App\Engine\Records\RecordReference;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Sharing\Commands\EndSharedLink\EndSharedLinkCommand;
use App\Engine\Sharing\Commands\UpdateSharedLink\UpdateSharedLinkCommand;
use App\Engine\Sharing\Dto\SharedLinkUpdate;
use Domain\Documents\Tests\Support\SeedsDocuments;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\FakeSecretStorage;
use Tests\Support\ReviewsSharedPages;

#[TestSubject(UpdateSharedLinkCommand::class)]
final class UpdateSharedLinkTest extends EngineTestCase
{
    use ReviewsSharedPages;
    use SeedsDocuments;

    public function test_the_same_link_shows_the_new_page_with_its_key_password_end_and_a_new_seal(): void
    {
        $this->sharePublicly();
        $this->actor();
        $document = $this->document();
        $password = hash('sha256', 'what the password gives');
        $this->issue($document->id, $this->press($this->reviewed($document->id), password: new Some($password)));
        $before = SharedLink::query()->sole();
        $this->writeLater($document, 'Second text.');
        $this->leaseShared(self::PUBLIC_ORIGIN);
        $reviewed = $this->reviewed($document->id);
        $operation = (string) Str::uuid();

        $first = $this->update($document->id, $reviewed, 1, $operation);
        $again = $this->update($document->id, $reviewed, 1, $operation);

        $after = SharedLink::query()->sole();

        $this->assertEquals($first, $again);
        $this->assertSame(2, $after->generation);
        $this->assertSame($before->key_digest->get(), $after->key_digest->get());
        $this->assertEquals($before->expires_at, $after->expires_at);
        $this->assertSame($password, $after->password_digest->get());
        $this->assertSame($before->issuer_actor_id, $after->issuer_actor_id);
        $this->assertSame($reviewed['copyId'], $after->copy_id->get());
        $this->assertNotSame($before->key_reference->get(), $after->key_reference->get());
        $this->assertSame(1, $this->secrets->count());
        $this->assertSame([$reviewed['copyId']], SharedCopy::query()->limit(5)->textsOf('id'));
    }

    public function test_a_key_that_cannot_be_opened_an_ended_link_and_an_older_generation_change_nothing(): void
    {
        $this->sharePublicly();
        $this->actor();
        $document = $this->document();
        $this->issue($document->id, $this->press($this->reviewed($document->id)));
        $shown = SharedLink::query()->sole();
        $reviewed = $this->reviewed($document->id);

        $this->assertThrows(fn () => $this->update($document->id, $reviewed, 7), SharedPageRefused::class);

        $this->app->instance(SecretStorage::class, new FakeSecretStorage());
        $this->assertThrows(fn () => $this->update($document->id, $reviewed, 1), SharedPageRefused::class);
        $this->app->instance(SecretStorage::class, $this->secrets);

        $this->assertSame($shown->copy_id->get(), SharedLink::query()->sole()->copy_id->get());
        $this->assertSame(1, $this->secrets->count());

        $this->dispatch(new EndSharedLinkCommand(new RecordReference('document', $document->id), 1));

        $this->assertThrows(fn () => $this->update($document->id, $reviewed, 1), SharedPageRefused::class);
        $this->assertTrue(SharedLink::query()->sole()->copy_id->isEmpty());
    }

    public function test_a_person_who_updates_the_link_of_another_gets_their_receipt_again(): void
    {
        $this->sharePublicly();
        $this->actor();
        $document = $this->document();
        $this->issue($document->id, $this->press($this->reviewed($document->id)));
        $this->actor();
        $reviewed = $this->reviewed($document->id);
        $operation = (string) Str::uuid();

        $first = $this->update($document->id, $reviewed, 1, $operation);

        $this->assertEquals($first, $this->update($document->id, $reviewed, 1, $operation));
    }

    /**
     * Presses Update for the reviewed page.
     *
     * @param  string  $documentId
     * @param  array{copyId: string, manifest: string}  $reviewed
     * @param  int  $generation
     * @param  string|null  $operationId
     * @return SharedLinkReceiptData
     */
    private function update(
        string $documentId,
        array $reviewed,
        int $generation,
        string|null $operationId = null,
    ): SharedLinkReceiptData {
        $update = new SharedLinkUpdate(
            $reviewed['copyId'],
            $reviewed['manifest'],
            $generation,
            $operationId ?? (string) Str::uuid(),
        );

        return $this->dispatch(new UpdateSharedLinkCommand(new RecordReference('document', $documentId), $update));
    }
}
