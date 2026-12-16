<?php
namespace Granam\MauticVocative\Tests\Language;

use Granam\MauticVocative\Tests\GranamTestWithMockery;

class LanguageResolverTest extends GranamTestWithMockery
{
    /**
     * @test
     * @dataProvider provideMainLanguage
     * @param list<string> $installedLanguages
     */
    public function Main_language_is_chosen(string $expected, array $installedLanguages, ?string $setting, string $locale): void
    {
        foreach ($installedLanguages as $ownLanguage) {
            $resolver = $this->createLanguageResolver($ownLanguage, $installedLanguages, $setting, $locale);
            self::assertSame($expected, $resolver->getMainLanguage());
            self::assertSame($expected === $ownLanguage, $resolver->isOwn(''));
        }
    }

    /** @return array<string, array{string, list<string>, string|null, string}> */
    public static function provideMainLanguage(): array
    {
        return [
            'the only plugin, whatever the setting and the locale are' => ['pl', ['pl'], 'cs', 'de_DE'],
            'setting before locale' => ['uk', ['cs', 'uk', 'pl'], 'uk', 'pl_PL'],
            'locale with a country' => ['pl', ['cs', 'uk', 'pl'], null, 'pl_PL'],
            'locale without a country' => ['pl', ['cs', 'uk', 'pl'], '', 'pl'],
            'setting of a removed plugin is skipped' => ['pl', ['cs', 'pl'], 'uk', 'pl_PL'],
            'setting written as a country' => ['uk', ['cs', 'uk'], 'UA', 'cs_CZ'],
            'Czech for a locale without a plugin' => ['cs', ['pl', 'cs', 'el'], null, 'en_US'],
            'the first one by its code without Czech' => ['el', ['uk', 'pl', 'el'], null, 'en_US'],
        ];
    }

    /**
     * @test
     * @dataProvider provideRequestedLanguage
     */
    public function Exactly_one_plugin_answers_for_a_requested_language(string $expectedOwner, string $requested): void
    {
        $installedLanguages = ['cs', 'pl', 'uk'];
        $owners = \array_values(\array_filter(
            $installedLanguages,
            fn (string $language): bool => $this->createLanguageResolver($language, $installedLanguages, 'pl')->isOwn($requested)
        ));
        self::assertSame([$expectedOwner], $owners);
    }

    /** @return array<string, array{string, string}> */
    public static function provideRequestedLanguage(): array
    {
        return [
            'code' => ['cs', 'cs'],
            'upper case' => ['cs', 'CS'],
            'locale' => ['cs', 'cs_CZ'],
            'locale with a dash' => ['uk', 'uk-UA'],
            'country' => ['cs', 'cz'],
            'nothing' => ['pl', ''],
            'without a plugin' => ['pl', 'de'],
            'token without a value' => ['pl', '{contactfield=preferred_locale}'],
        ];
    }
}
