<?php

namespace App\Support;

class LocaleCompleteness
{
    /**
     * Compute locale-completeness flags across one or more translatable attribute maps.
     *
     * @param  array<int, array<string, mixed>>  $translationMaps
     * @return array{has_en: bool, has_ar: bool, locale_status: string}
     */
    public static function evaluate(array $translationMaps): array
    {
        $hasEn = true;
        $hasAr = true;

        foreach ($translationMaps as $map) {
            $enVal = $map['en'] ?? null;
            $arVal = $map['ar'] ?? null;

            if (is_array($enVal) ? count($enVal) === 0 : trim((string) $enVal) === '') {
                $hasEn = false;
            }

            if (is_array($arVal) ? count($arVal) === 0 : trim((string) $arVal) === '') {
                $hasAr = false;
            }
        }

        $status = match (true) {
            $hasEn && $hasAr => 'complete',
            $hasEn => 'en_only',
            $hasAr => 'ar_only',
            default => 'incomplete',
        };

        return [
            'has_en' => $hasEn,
            'has_ar' => $hasAr,
            'locale_status' => $status,
        ];
    }
}
