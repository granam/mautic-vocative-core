<?php
namespace Granam\MauticVocative\Tests;

use PHPUnit\Framework\TestCase;

class TranslationsTest extends TestCase
{
    private const TRANSLATIONS = __DIR__ . '/../Translations';

    /** Of https://language-packs.mautic.com/manifest.json (2026-12-18), en_US of Mautic itself and lv_LV of our Latvian plugin. */
    private const LOCALES = [
        'ar', 'be_BY', 'bg_BG', 'bs_BA', 'ca_ES', 'cs', 'da', 'de', 'de_AT', 'de_CH', 'el', 'en_AU', 'en_GB', 'en_US', 'eo',
        'es', 'es_AR', 'es_MX', 'et', 'eu', 'fa_IR', 'fi_FI', 'fil', 'fr', 'he_IL', 'hi', 'hi_IN', 'hr_HR', 'hu', 'id_ID',
        'it_IT', 'ja', 'ko_KR', 'lt_LT', 'lv_LV', 'mk_MK', 'nb_NO', 'nl', 'nl_BE', 'pl_PL', 'pt_BR', 'pt_PT', 'ro_RO', 'ru',
        'ru_RU', 'sk', 'sl_SI', 'sr_RS', 'sv', 'th', 'tr', 'uk_UA', 'vi_VN', 'zh-Hans', 'zh_CN', 'zh_Hans', 'zh_TW',
    ];

    private const KEYS = [
        'mautic.config.tab.vocativeconfig',
        'mautic.vocative.main_language',
        'mautic.vocative.main_language.default',
        'mautic.vocative.main_language.tooltip',
    ];

    private const COPIES = [
        'en_AU' => 'en_US', 'en_GB' => 'en_US', 'de_AT' => 'de', 'de_CH' => 'de', 'es_AR' => 'es', 'es_MX' => 'es',
        'hi_IN' => 'hi', 'nl_BE' => 'nl', 'ru_RU' => 'ru', 'zh-Hans' => 'zh_CN', 'zh_Hans' => 'zh_CN',
    ];

    /** @test */
    public function Every_language_of_Mautic_has_translations(): void
    {
        $locales = \array_map('basename', \glob(self::TRANSLATIONS . '/*', \GLOB_ONLYDIR) ?: []);
        \sort($locales);
        $expected = self::LOCALES;
        \sort($expected);
        self::assertSame($expected, $locales);
    }

    /**
     * @test
     * @dataProvider provideLocale
     */
    public function Translations_are_read_by_Mautic(string $locale): void
    {
        $english = $this->readAsMautic('en_US');
        $translations = $this->readAsMautic($locale);
        $keys = \array_keys($translations);
        \sort($keys);
        $expected = self::KEYS;
        \sort($expected);
        self::assertSame($expected, $keys);
        foreach ($translations as $key => $text) {
            self::assertIsString($text, $key);
            self::assertNotSame('', \trim($text), $key);
        }
        $tooltip = $translations['mautic.vocative.main_language.tooltip'];
        self::assertMatchesRegularExpression('~\[[^|\]]+\|vocative\]~u', $tooltip);
        // Mautic's form theme puts a tooltip into the title attribute raw
        self::assertDoesNotMatchRegularExpression('~["<>&]~', $tooltip);
        if (!\str_starts_with($locale, 'en_')) {
            self::assertSame([], \array_intersect_assoc($english, $translations), "$locale has English texts");
        }
    }

    /** @test */
    public function A_regional_variant_has_the_texts_of_its_language(): void
    {
        foreach (self::COPIES as $variant => $language) {
            self::assertFileEquals(self::TRANSLATIONS . "/$language/messages.ini", self::TRANSLATIONS . "/$variant/messages.ini");
        }
    }

    /** @return array<string, array{string}> */
    public static function provideLocale(): array
    {
        return \array_combine(self::LOCALES, \array_map(static fn(string $locale): array => [$locale], self::LOCALES));
    }

    /** @return array<string, mixed> */
    private function readAsMautic(string $locale): array
    {
        $file = self::TRANSLATIONS . "/$locale/messages.ini";
        self::assertFileExists($file);
        $content = \file_get_contents($file);
        self::assertIsString($content);
        self::assertTrue(\mb_check_encoding($content, 'UTF-8'), $file);
        // as Mautic's TranslationLoader, which skips a file it can not parse without a word outside the dev environment
        $messages = \parse_ini_string($content, true);
        self::assertIsArray($messages, $file);
        foreach (self::KEYS as $key) {
            self::assertSame(1, \preg_match_all('~^' . \preg_quote($key, '~') . '\s*=~m', $content), "$key once in $file");
        }

        return $messages;
    }
}
