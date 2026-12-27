<?php

declare(strict_types=1);

namespace App\Http\Dialogs;

use App\Http\Attributes\DialogComponent;

/**
 * One step of a dialog whose steps hold a few lines or fields, in a smaller frame than that of other steps.
 */
#[DialogComponent('components/dialog/ShortStepDialog')]
abstract class ShortStepDialog extends StepDialog {}
