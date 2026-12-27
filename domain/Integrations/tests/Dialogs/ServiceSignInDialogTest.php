<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Dialogs;

use App\Engine\SignIns\Enums\SignInFieldType;
use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Http\Dialogs\ServiceSignInDialog;
use Domain\Integrations\Tests\Support\SeedsServices;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ServiceSignInDialog::class)]
final class ServiceSignInDialogTest extends EngineTestCase
{
    use SeedsServices;

    public function test_it_names_the_host_and_the_fields_of_each_way_and_no_value(): void
    {
        $this->actor();

        $draft = $this->weatherDraft($this->weatherSpecification());

        $this->drafts()->keep($draft);

        $dialog = DialogReferenceData::forRecord(ServiceSignInDialog::class, $draft->id);

        $values = $this->assertDialog(route('integrations.index'), $dialog, static fn (AssertableInertia $page) => $page
            ->has('dialog.signInForm.ways', 1)
            ->where('dialog.signInForm.ways.0.fields.0.type', SignInFieldType::Key->value)
            ->where('dialog.signInForm.skipLabel', null));

        $content = json_encode($values, JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('api.weather.example', $content);
        $this->assertStringNotContainsString(self::WEATHER_KEY, $content);
    }
}
