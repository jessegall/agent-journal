<?php

declare(strict_types=1);

namespace Domain\Documents\Enums;

/**
 * @deprecated
 */
enum UploadType: string
{
    case DocumentBody = 'document_body';
    case EditReplacement = 'edit_replacement';
    case ReportBody = 'report_body';
}
