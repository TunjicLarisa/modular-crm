<?php

namespace App\Modules\Tickets\Enums;

enum FiscalizationStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}
