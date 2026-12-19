<?php

namespace App\Enums;

enum NewsVisualType: string
{
    case TIMELINE = 'timeline';
    case TOKENS = 'tokens';
    case MOTION = 'motion';
    case ARCHITECTURE = 'architecture';
    case STUDIO = 'studio';
}
