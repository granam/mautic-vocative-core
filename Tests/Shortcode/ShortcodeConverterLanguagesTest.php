<?php
namespace Granam\MauticVocative\Tests\Shortcode;

use Granam\MauticVocative\Tests\CzechLanguage;
use Granam\MauticVocative\Tests\GranamTestWithMockery;
use Granam\MauticVocative\Tests\PrefixingLanguage;

class ShortcodeConverterLanguagesTest extends GranamTestWithMockery
{
    /**
     * @test
     */
    public function Each_plugin_converts_only_its_own_shortcodes(): void
    {
        $text = '[Karel|vocative] [Karel|vocative_cs] [Karel|vocative_eo] [Karel|vocative(lang=eo)] [Karel|vocative_de]'
            . ' [ |vocative_de(a,b,friend)]';
        $czech = $this->createConverterOf(new CzechLanguage(), 'cs', ['cs', 'eo'], 'cs');
        $other = $this->createConverterOf(new PrefixingLanguage(), 'eo', ['cs', 'eo'], 'cs');

        self::assertSame(
            [
                '[Karel|vocative]' => 'Karle',
                '[Karel|vocative_cs]' => 'Karle',
                '[Karel|vocative_de]' => 'Karel',
                '[ |vocative_de(a,b,friend)]' => 'friend',
            ],
            $czech->findAndReplace($text)
        );
        self::assertSame(
            ['[Karel|vocative_eo]' => 'ho Karel', '[Karel|vocative(lang=eo)]' => 'ho Karel'],
            $other->findAndReplace($text)
        );
    }

    /**
     * @test
     */
    public function Shared_shortcode_with_language_of_the_contact_belongs_to_every_plugin(): void
    {
        $ofContact = '[{contactfield=firstname}|vocative(lang={contactfield=preferred_locale})]';
        $text = "$ofContact [a|vocative] [a|vocative_eo] $ofContact";
        $czech = $this->createConverterOf(new CzechLanguage(), 'cs', ['cs', 'eo'], 'cs');
        $other = $this->createConverterOf(new PrefixingLanguage(), 'eo', ['cs', 'eo'], 'cs');

        self::assertSame([$ofContact, '[a|vocative]'], $czech->findShared($text));
        self::assertSame([$ofContact, '[a|vocative_eo]'], $other->findShared($text));
    }

    /**
     * @test
     * @dataProvider provideAliases
     */
    public function Alias_is_used_by_gender(string $expected, string $name): void
    {
        $converter = $this->createConverterOf(new PrefixingLanguage(), 'eo', ['eo']);
        $shortcode = "[$name|vocative(sir,madam,friend)]";
        self::assertSame([$shortcode => $expected], $converter->findAndReplace($shortcode));
    }

    /** @return array<string, array{string, string}> */
    public static function provideAliases(): array
    {
        return [
            'male' => ['ho sir', 'Adam'],
            'female' => ['ho madam', 'Eva'],
            'name of both genders is kept' => ['ho Andrea', 'Andrea'],
            'empty' => ['ho friend', ''],
            'not a name' => ['ho friend', '12345'],
        ];
    }

    /**
     * @test
     */
    public function Token_without_a_value_is_not_a_name(): void
    {
        $converter = $this->createConverterOf(new PrefixingLanguage(), 'eo', ['eo']);
        $shortcode = '[{contactfield=firstname}|vocative(sir,madam,friend)]';
        self::assertSame([$shortcode => '{contactfield=firstname}'], $converter->findAndReplace($shortcode));
    }

    /**
     * @test
     */
    public function Alias_ending_with_a_non_letter_is_left_as_it_is(): void
    {
        $converter = $this->createConverterOf(new PrefixingLanguage(), 'eo', ['eo']);
        $shortcode = '[Adam|vocative(For ladies only!)]';
        self::assertSame([$shortcode => 'For ladies only!'], $converter->findAndReplace($shortcode));
    }
}
