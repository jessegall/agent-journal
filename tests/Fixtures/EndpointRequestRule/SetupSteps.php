<?php

declare(strict_types=1);

namespace Tests\Fixtures\EndpointRequestRule;

use App\Http\Layouts\Setups\ExtensionSetupStepPageLayout;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route as PageRoute;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

#[Scoped]
class SetupStepRequest extends FormRequest {}

#[Scoped]
final class BoxSetupRequest extends SetupStepRequest {}

#[Scoped]
class LabelRequest extends FormRequest {}

#[Scoped]
final class PrinterSetupRequest extends LabelRequest {}

#[PageRoute('/labels/setup/box', 'labels.setup.box')]
#[PageRequest(BoxSetupRequest::class)]
final class BoxSetupPage extends ExtensionSetupStepPageLayout {}

#[PageRoute('/labels/setup/printer', 'labels.setup.printer')]
#[PageRequest(PrinterSetupRequest::class)]
final class PrinterSetupPage extends ExtensionSetupStepPageLayout {}
