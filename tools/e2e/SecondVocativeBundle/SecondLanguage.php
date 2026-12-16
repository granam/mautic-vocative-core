<?php
namespace MauticPlugin\SecondVocativeBundle;

use MauticPlugin\SecondVocativeBundle\Core\Language\Gender;
use MauticPlugin\SecondVocativeBundle\Core\Language\Language;

/** Esperanto has no vocative, so this one can not be taken for that of another plugin. */
class SecondLanguage implements Language
{
    public function toVocative(string $name): string
    {
        return "ho $name";
    }

    public function getGender(string $name): ?Gender
    {
        return null;
    }
}
