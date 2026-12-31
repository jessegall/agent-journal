<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Commands\RefuseIntegrationChange\RefuseIntegrationChangeCommand;
use Domain\Integrations\Data\RefuseIntegrationChangeData;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Domain\TestExtension\Listeners\KeepDecidedChange;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An extension keeps its own list of what was decided on changes at services.
 */
#[RequiresOptionalDomain(IntegrationsDomain::class)]
#[TestSubject(KeepDecidedChange::class)]
final class KeepDecidedChangeTest extends EngineTestCase
{
    use SeedsChanges;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_a_refused_change_is_kept_as_a_note_with_its_reason(): void
    {
        $change = $this->preparedChange();
        $data = RefuseIntegrationChangeData::new('Too early.');

        $this->dispatch(new RefuseIntegrationChangeCommand($change->id, $data));

        $expected = __('test_extension.note_of_decision', [
            'title' => $change->title,
            'status' => IntegrationChangeStatus::Refused->value,
            'reason' => 'Too early.',
        ]);

        $this->assertSame($expected, Note::query()->sole()->title);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
