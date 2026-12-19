<?php
namespace Granam\MauticVocative\Tests\Shortcode;

use Granam\MauticVocative\Shortcode\Shortcode;
use Granam\MauticVocative\Shortcode\ShortcodeParser;
use PHPUnit\Framework\TestCase;

class ShortcodeParserTest extends TestCase
{
    /**
     * @test
     * @dataProvider provideShortcode
     */
    public function Shortcode_is_parsed(
        string $text,
        string $name,
        string $language = '',
        ?string $maleAlias = null,
        ?string $femaleAlias = null,
        ?string $emptyNameAlias = null
    ): void
    {
        self::assertEquals(
            [new Shortcode($text, $name, $language, $maleAlias, $femaleAlias, $emptyNameAlias)],
            (new ShortcodeParser())->findShortcodes("foo $text bar")
        );
    }

    /** @return array<array<string|null>> */
    public static function provideShortcode(): array
    {
        return [
            ['[Karel|vocative]', 'Karel'],
            ['[ [First Name] | vocative ]', 'First Name'],
            ['%5BKarel|vocative%5D', 'Karel'],
            ['%5BKarel|vocative(a,b%5D', 'Karel', '', 'a', 'b'],
            ['[|vocative]', ''],
            ["[\u{A0}Karel\u{A0}|\u{A0}vocative\u{A0}(\u{A0}a\u{A0})\u{A0}]", 'Karel', '', 'a'],
            ['[{contactfield=firstname|friend}|vocative]', '{contactfield=firstname|friend}'],
            ['[Karel|vocative(a,b]', 'Karel', '', 'a', 'b'],
            ['[Karel|vocative_pl]', 'Karel', 'pl'],
            ['[Karel|VOCATIVE_PL]', 'Karel', 'PL'],
            ['[Karel|vocative_pl_PL(a)]', 'Karel', 'pl_PL', 'a'],
            ['[Karel|vocative_pl(a,b,c)]', 'Karel', 'pl', 'a', 'b', 'c'],
            ['[Karel|vocative(lang=pl)]', 'Karel', 'pl'],
            ['[Karel|vocative(lang = pl_PL , a, b)]', 'Karel', 'pl_PL', 'a', 'b'],
            ['[Karel|vocative(a,,c,lang=pl)]', 'Karel', 'pl', 'a', null, 'c'],
            ['[Karel|vocative_cs(lang=pl)]', 'Karel', 'cs'],
            [
                '[{contactfield=firstname}|vocative(lang={contactfield=preferred_locale})]',
                '{contactfield=firstname}',
                '{contactfield=preferred_locale}',
            ],
            ['[Karel|vocative(language)]', 'Karel', '', 'language'],
            ['[Karel [VIP]|vocative]', 'Karel [VIP]'],
            ['[[VIP] Karel|vocative(a)]', '[VIP] Karel', '', 'a'],
            ['[[First Name] [Last Name]|vocative]', '[First Name] [Last Name]'],
            ['%5BKarel [VIP]|vocative%5D', 'Karel [VIP]'],
        ];
    }

    /**
     * @test
     */
    public function Encoded_brackets_before_shortcode_are_left_out(): void
    {
        $shortcodes = (new ShortcodeParser())->findShortcodes('?ids%5B0%5D=%5BKarel|vocative%5D');
        self::assertEquals([new Shortcode('%5BKarel|vocative%5D', 'Karel', '', null, null, null)], $shortcodes);
    }

    /**
     * @test
     * @dataProvider provideTextBeforeShortcode
     */
    public function Bracket_before_shortcode_is_left_out(string $text): void
    {
        $shortcodes = (new ShortcodeParser())->findShortcodes("$text [Karel|vocative]");
        self::assertEquals([new Shortcode('[Karel|vocative]', 'Karel', '', null, null, null)], $shortcodes);
    }

    /** @return array<array{string}> */
    public static function provideTextBeforeShortcode(): array
    {
        return [['['], ['[1]'], ['see [1] and [2'], ['[if mso]> <![endif]'], ['[a [b] c]'], ['[a [b] ['], ['[ [1] ']];
    }

    /**
     * @test
     */
    public function Other_texts_are_not_shortcodes(): void
    {
        self::assertSame([], (new ShortcodeParser())->findShortcodes('vocative [Karel] [Karel|vocatives] [Karel|vocative_] [Karel|upper]'));
    }

    /**
     * @test
     * @dataProvider provideLongText
     */
    public function Long_text_is_searched(string $text): void
    {
        self::assertCount(1, (new ShortcodeParser())->findShortcodes("$text [Karel|vocative]"));
    }

    /** @return array<string, array{string}> */
    public static function provideLongText(): array
    {
        $spaces = \str_repeat(' ', 20000);

        return [
            'spaces after a bracket' => ["[$spaces vocative"],
            'spaces in a double bracket' => ["[$spaces [$spaces a $spaces"],
            'spaces after a pipe' => ["[a $spaces | $spaces"],
            'spaces after the keyword' => ["[a|vocative $spaces x"],
            'spaces in options' => ["[a|vocative( $spaces x"],
            'embedded image' => ['[' . \str_repeat('a', 3000000) . ' vocative'],
            'a lot of pipes' => ['[' . \str_repeat('|a ', 100000)],
            'a lot of brackets' => [\str_repeat('[ %5B ', 20000)],
            'a lot of notes' => ['[' . \str_repeat('[a] ', 100000)],
            'a lot of notes not closed' => [\str_repeat('[a [b] ', 50000)],
            'a long note not closed' => ['[a [' . \str_repeat('b', 3000000)],
        ];
    }

    /**
     * @test
     */
    public function Invalid_character_does_not_matter_out_of_shortcode(): void
    {
        $shortcodes = (new ShortcodeParser())->findShortcodes("\xC5 [Jana\xFF|vocative] [Karel|vocative] \xFF");
        self::assertContainsEquals(new Shortcode('[Karel|vocative]', 'Karel', '', null, null, null), $shortcodes);
    }
}
