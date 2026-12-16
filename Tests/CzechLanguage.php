<?php
namespace Granam\MauticVocative\Tests;

use Granam\CzechVocative\CzechName;
use Granam\MauticVocative\Language\Gender;
use Granam\MauticVocative\Language\Language;

class CzechLanguage implements Language
{
    private CzechName $czechName;

    public function __construct()
    {
        $this->czechName = new CzechName();
    }

    public function toVocative(string $name): string
    {
        return $this->czechName->vocative($name);
    }

    public function getGender(string $name): ?Gender
    {
        return $this->czechName->isMale($name) ? Gender::Male : Gender::Female;
    }
}
