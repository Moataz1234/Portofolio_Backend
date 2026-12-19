<?php

namespace App\Enums;

enum ProjectTemplateType: string
{
    case CASE_STUDY = 'case_study';
    case PHOTOSHOOT = 'photoshoot';
    case SOCIAL_MEDIA = 'social_media';
    case BRANDING = 'branding';
}
