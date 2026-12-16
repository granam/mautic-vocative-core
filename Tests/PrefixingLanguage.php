<?php
namespace Granam\MauticVocative\Tests;

use Granam\MauticVocative\Language\Gender;
use Granam\MauticVocative\Language\Language;

class PrefixingLanguage implements Language
{
    public function toVocative(string $name): string
    {
        return \preg_match('~\p{L}~u', $name) === 1 ? "ho $name" : '';
    }

    public function getGender(string $name): ?Gender
    {
        return match ($name) {
            'Adam' => Gender::Male,
            'Eva' => Gender::Female,
            default => null,
        };
    }
}
