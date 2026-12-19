<?php

namespace App\Enums;

enum TelemetryEventType: string
{
    case PAGE_VIEW = 'page_view';
    case PROJECT_VIEW = 'project_view';
    case CV_DOWNLOAD = 'cv_download';
}
