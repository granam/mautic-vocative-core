<?php
namespace Granam\MauticVocative\Tests\Shortcode;

use Granam\MauticVocative\Language\Gender;
use Granam\MauticVocative\Language\Language;
use Granam\MauticVocative\Tests\GranamTestWithMockery;

class ShortcodeConverterNotesAndTagsTest extends GranamTestWithMockery
{
    /**
     * @test
     * @dataProvider provideNameWithNoteOrTags
     */
    public function Only_the_name_is_converted(string $text, string $expected): void
    {
        self::assertSame($expected, \strtr($text, $this->createCzechConverter()->findAndReplace($text)));
    }

    /** @return array<array{string, string}> */
    public static function provideNameWithNoteOrTags(): array
    {
        return [
            ['Hi [Petr [VIP]|vocative]!', 'Hi Petře!'],
            ['Hi [[VIP] Petr|vocative]!', 'Hi Petře!'],
            ['Hi [Petr (VIP)|vocative]!', 'Hi Petře!'],
            ['Hi [(VIP) Petr|vocative]!', 'Hi Petře!'],
            ['Hi [Petr (VIP) [test]|vocative]!', 'Hi Petře!'],
            ['Hi [Petr (VIP (x))|vocative]!', 'Hi Petře!'],
            ['Hi [Petr [VIP] Novák|vocative]!', 'Hi Petr Nováku!'],
            ['Hi [Petr [VIP]Novák|vocative]!', 'Hi Petr Nováku!'],
            ["Hi [Petr\u{A0}(VIP)\u{A0}Novák|vocative]!", "Hi Petr\u{A0}Nováku!"],
            ['Hi [Jana [test]|vocative(Pane!,Paní!)]', 'Hi Paní!'],
            ['Hi [Monika (Оксана)|vocative(Pane!,Paní!)]', 'Hi Paní!'],
            ['Hi [Petr [VIP]|vocative_de]!', 'Hi Petr [VIP]!'],
            ['Hi [()|vocative(a,b,Friend!)]', 'Hi Friend!'],
            'nothing but a note' => ['Hi [(Petr)|vocative]!', 'Hi Petře!'],
            'two fields in a preview' => ['Hi [[Petr] [Novák]|vocative]!', 'Hi Petr Nováku!'],
            'not closed' => ['Hi [Petr (VIP|vocative_de]!', 'Hi Petr (VIP!'],

            'note between words' => ['Hi [Petr(VIP)Novák|vocative]!', 'Hi Petr Nováku!'],
            'note before a comma' => ['Hi [Novák (VIP), Petr|vocative]!', 'Hi Novák, Petře!'],
            'note before an exclamation mark' => ['Hi [Petr (VIP)!|vocative]', 'Hi Petr!'],
            'note and a number' => ['Hi [123 (VIP)|vocative_de]!', 'Hi 123 (VIP)!'],
            'more notes before a word' => ['Hi [Petr [a][b]Novák|vocative]!', 'Hi Petr Nováku!'],

            ['Hi [<span>Petr</span>|vocative]!', 'Hi <span>Petře</span>!'],
            ['Hi [<strong>Petr</strong>|vocative]!', 'Hi <strong>Petře</strong>!'],
            ['Hi [<b><i>Petr</i></b>|vocative]!', 'Hi <b><i>Petře</i></b>!'],
            ['Hi [<span title="a > b">Petr</span>|vocative]!', 'Hi <span title="a > b">Petře</span>!'],
            ['Hi [<!-- a --> Petr|vocative]!', 'Hi <!-- a --> Petře!'],
            ['Hi [<span>Jana</span>|vocative(Pane!,Paní!)]', 'Hi Paní!'],
            ['Hi [<span>Petr</span>|vocative(Pane!,Paní!)]', 'Hi Pane!'],
            ['Hi [<span></span>|vocative(Pane!,Paní!,Friend!)]', 'Hi Friend!'],
            ['Hi [<b>Petr [VIP]</b>|vocative]!', 'Hi <b>Petře</b>!'],
            ['Hi [<b>[Petr]</b>|vocative]!', 'Hi <b>Petře</b>!'],
            ['Hi [<b>Petr (VIP)</b>|vocative_de]!', 'Hi <b>Petr (VIP)</b>!'],
            ['Hi [<b></b>|vocative_de(a,b,c)]!', 'Hi <b></b>!'],
            'more tags' => ['Hi [<b>Petr</b> <i>Novák</i>|vocative]!', 'Hi <b>Petr</b> <i>Nováku</i>!'],
            'line break' => ['Hi [Petr<br>Novák|vocative]!', 'Hi Petr<br>Nováku!'],
            'tags in a note' => ['Hi [Petr (<b>VIP</b>)|vocative]!', 'Hi Petře<b></b>!'],
            'tags in a square note' => ['Hi [Petr [<b>VIP</b>]|vocative]!', 'Hi Petře<b></b>!'],
            'plain text of <em>' => ['Hi [_Petr_|vocative]!', 'Hi _Petře_!'],
            'plain text of <em> with an alias' => ['Hi [_Jana_|vocative(Pane!,Paní!)]', 'Hi Paní!'],
            'brackets in an attribute' => ['Hi [<i title="(a)">Petr</i>|vocative]!', 'Hi <i title="(a)">Petře</i>!'],
            'address' => ['Hi [Petr <petr@example.com>|vocative(Pane!)]', 'Hi Pane!'],
            'no tag' => ['Hi [Petr <nick>|vocative(Pane!)]', 'Hi Pane!'],
            'no tag with a name' => ['Hi [<Petr>|vocative]!', 'Hi <Petr>!'],
            'blocks' => ['[<div>Petr</div><div>Novák</div>|vocative]', '<div>Petr</div><div>Nováku</div>'],
            'quotes out of a tag' => ['Hi ["<b>Petr</b>"|vocative]!', 'Hi "<b>Petr</b>"!'],
            'exclamation mark out of a tag' => ['Hi [<b>Petr</b>!|vocative]', 'Hi <b>Petr</b>!'],
            'plain text of a link' => ['Hi [Petr [https://example.com/a_b]|vocative]!', 'Hi Petře [https://example.com/a_b]!'],
            'plain text of a link with an alias' => ['Hi [Petr [https://example.com/]|vocative(Pane!)]', 'Hi Pane!'],
            'plain text of <em> in a link' => ['Hi [_Petr_ [https://example.com/]|vocative]!', 'Hi _Petře_ [https://example.com/]!'],
            'plain text of <em> in a link with an alias' => ['Hi [_Jana_ [https://example.com/]|vocative(Pane!,Paní!)]', 'Hi Paní!'],
            'underscore in a name' => ['Hi [Petr_&_Jana|vocative]!', 'Hi Petr_&_Jano!'],
            'plain text of <em> in brackets' => ['Hi [_(Petr)_|vocative]!', 'Hi _Petře_!'],
            'plain text of <em> in a note' => ['Hi [Jana (_x_) [y_]|vocative]!', 'Hi Jano!'],
            'note before a tag' => ['Hi [Petr [VIP]<b>Novák</b>|vocative]!', 'Hi Petr <b>Nováku</b>!'],
            'note in a tag before a word' => ['Hi [<b>Petr (VIP)</b>Novák|vocative]!', 'Hi <b>Petr </b>Nováku!'],
            'note first in a tag' => ['Hi [<b>(VIP) Petr</b>|vocative]!', 'Hi <b>Petře</b>!'],
            'self-closed tag with an alias' => ['Hi [<a href=http://x.cz/>Petr</a>|vocative(Pane!)]', 'Hi Pane!'],
            'token' => ['Hi [<b>{contactfield=firstname}</b>|vocative]!', 'Hi <b>{contactfield=firstname}</b>!'],
            'token in an attribute' => ['Hi [<b title="{a}">Jana</b>|vocative(Pane!,Paní!)]', 'Hi Paní!'],
            'token in a note' => ['Hi [Petr (see {a})|vocative]!', 'Hi Petře!'],
            'tag inside a word' => ['Hi [<b>P</b>etr|vocative]!', 'Hi <b>Petře</b>!'],

            'closing tag left out' => ['<b>Hi [Jana</b>|vocative]!', '<b>Hi Jano</b>!'],
            'opening tag left out' => ['Hi [<b>Jana|vocative]</b>!', 'Hi <b>Jano</b>!'],
            'closing tag left out with an alias' => ['<b>Hi [Jana</b>|vocative(Pane!,Paní!)]', '<b>Hi Paní!</b>'],
            'opening tag left out with an alias' => ['Hi [<b>Jana|vocative(Pane!,Paní!)]</b>', 'Hi <b>Paní!</b>'],

            'line break with an alias' => ['Hi [Petr<br>|vocative(Pane!,Paní!)]', 'Hi Pane!'],
            'tags of others with an alias' => ['<b>Hi [</b>Jana<i>|vocative(Pane!,Paní!)]</i>', '<b>Hi </b>Paní!<i></i>'],
            'closing tag left out without a name' => ['<b>Hi [</b>|vocative]!', '<b>Hi </b>!'],
            'nothing in tags' => ['Hi [<b> </b>|vocative(a,b,Friend!)]', 'Hi Friend!'],
            'nothing but an entity in tags' => ['Hi [<b>&nbsp;</b>|vocative(a,b,Friend!)]', 'Hi Friend!'],

            'entity before a name' => ['Dear[&nbsp;Petr|vocative]', 'Dear&nbsp;Petře'],
            'entity before a name with a note' => ['Dear[&nbsp;Petr (VIP)|vocative]', 'Dear&nbsp;Petře'],
            'entity after a name with a note' => ['[(VIP) <b>Petr&nbsp;</b>|vocative]Novák', '<b>Petře&nbsp;</b>Novák'],
            'entity after a name' => ['[Petr&nbsp;|vocative]Novák', 'Petře&nbsp;Novák'],
            'entity next to a tag' => ['Hi [<b>Petr&nbsp;</b>|vocative]!', 'Hi <b>Petře&nbsp;</b>!'],
            'entity in a name' => ['Hi [<b>Vojt&#283;ch</b>|vocative]!', 'Hi <b>Vojtěchu</b>!'],
            'entity between tags' => ['Hi [<b>Petr</b>&nbsp;Novák|vocative]!', 'Hi <b>Petr</b>&nbsp;Nov&aacute;ku!'],
            'entity in an attribute' => ['Hi [<a href="?a=1&amp;b=2">Petr</a>|vocative]!', 'Hi <a href="?a=1&amp;b=2">Petře</a>!'],
            'encoded tag stays encoded' => ['Hi [&lt;i&gt; <b>Petr</b>|vocative]!', 'Hi &lt;I&gt; <b>Petře</b>!'],
        ];
    }

    /**
     * @test
     * @dataProvider provideVocativeOfMoreWords
     */
    public function Words_of_vocative_stay_in_their_tags(string $name, string $vocative, string $expected): void
    {
        $language = $this->mockery(Language::class);
        $language->shouldReceive('getGender')->andReturn(null);
        $language->shouldReceive('toVocative')->andReturn($vocative);

        self::assertSame(["[$name|vocative]" => $expected], $this->createConverterOf($language)->findAndReplace("[$name|vocative]"));
    }

    /** @return array<string, array{string, string, string}> */
    public static function provideVocativeOfMoreWords(): array
    {
        return [
            'the same count' => ['<b>Petar</b> <i>Petrović</i>', 'Petre Petroviću', '<b>Petre</b> <i>Petroviću</i>'],
            'less words' => ['<b>Petar</b> <i>Petrović</i>', 'Petre', '<b>Petre</b><i></i>'],
            'more words' => ['<b>Petar</b> <i>Petrović</i>', 'Dragi Petre Petroviću', '<b>Dragi Petre Petroviću</b><i></i>'],
            'a word in more tags' => ['<b>P</b>etar <i>Petrović</i>', 'Petre Petroviću', '<b>Petre Petroviću</b><i></i>'],
            'line break as a space' => ['Petar<br>Petrović', 'Petre Petroviću', 'Petre<br>Petroviću'],
            'quotes changed' => ['"<b>Petar</b>"', 'Petre', '<b>Petre</b>'],
            'quotes kept' => ['"<b>Petar</b>"', '"Petre"', '"<b>Petre</b>"'],
            'more words in quotes' => ['„<b>Petar</b>“', '„Dragi Petre“', '<b>„Dragi Petre“</b>'],
            'comma after a tag' => ['<b>Petrović</b>, Petar', 'Petroviću, Petre', '<b>Petroviću</b>, Petre'],
            'hyphen after a tag' => ['<b>Ana</b>-Marija', 'Ano-Marijo', '<b>Ano</b>-Marijo'],
            'quotes in the middle' => ['Petar "<b>Pera</b>" Petrović', 'Petre "Pero" Petroviću', 'Petre "<b>Pero</b>" Petroviću'],
            'spaces changed' => ['<b>Petar</b>  Petrović', 'Petre Petroviću', '<b>Petre</b>  Petroviću'],
            'number in a tag' => ['<b>1. Petar</b>', '1. Petre', '<b>1. Petre</b>'],
            'number removed' => ['<b>1. Petar</b>', 'Petre', '<b>Petre</b>'],
            'number only' => ['<b>12 3</b>', '12 4', '<b>12 4</b>'],
            'without tags' => ['Petar  Petrović', 'Petre Petroviću', 'Petre Petroviću'],
        ];
    }

    /**
     * @test
     */
    public function Name_without_vocative_is_as_empty(): void
    {
        $language = $this->mockery(Language::class);
        $language->shouldReceive('getGender')->andReturn(null);
        $language->shouldReceive('toVocative')->andReturnUsing(fn (string $name): string => $name === '123' ? '' : $name);
        $text = '<b>Hi [123</b>|vocative(a,b,Friend!)] [<i>123</i>|vocative]';

        self::assertSame(
            '<b>Hi Friend!</b> ',
            \strtr($text, $this->createConverterOf($language)->findAndReplace($text))
        );
    }

    /**
     * @test
     */
    public function Number_is_not_replaced_by_its_note(): void
    {
        $language = $this->mockery(Language::class);
        $language->shouldReceive('getGender')->with('123 (VIP)')->andReturn(null);
        $language->shouldReceive('toVocative')->with('123 (VIP)')->andReturn('');

        self::assertSame(
            ['[123 (VIP)|vocative(a,b,Friend!)]' => 'Friend!'],
            $this->createConverterOf($language)->findAndReplace('[123 (VIP)|vocative(a,b,Friend!)]')
        );
    }

    /**
     * @test
     * @dataProvider provideLongName
     */
    public function Long_name_gets_its_vocative(string $name): void
    {
        $language = $this->mockery(Language::class);
        $language->shouldReceive('getGender')->andReturn(null);
        $language->shouldReceive('toVocative')->once()->andReturnArg(0);

        self::assertCount(1, $this->createConverterOf($language)->findAndReplace("[$name|vocative]"));
    }

    /**
     * @test
     * @dataProvider provideLongName
     */
    public function Long_name_is_converted(string $name): void
    {
        $language = $this->mockery(Language::class);
        $language->shouldReceive('getGender')->once()->andReturn(Gender::Male);

        self::assertSame(
            ["[$name|vocative(Friend!)]" => 'Friend!'],
            $this->createConverterOf($language)->findAndReplace("[$name|vocative(Friend!)]")
        );
    }

    /** @return array<string, array{string}> */
    public static function provideLongName(): array
    {
        return [
            'letters' => [\str_repeat('a', 3000000)],
            'spaces' => ['a' . \str_repeat(' ', 100000) . 'a'],
            'spaces before a note' => ['Petr' . \str_repeat(' ', 100000) . 'a (a)' . \str_repeat(' ', 100000) . 'a'],
            'spaces before a tag' => ['<b>1.' . \str_repeat(' ', 100000) . '</b>' . \str_repeat(' ', 100000) . 'Petr <i> </i>'],
            'punctuation' => ['<b>Petr</b>' . \str_repeat('!', 100000)],
            'image in a tag' => ['Petr <img src="' . \str_repeat('a', 3000000) . '">'],
            'tags' => [\str_repeat('<b>Petr</b> ', 20000)],
            'tags in tags' => [\str_repeat('<b>', 20000) . 'Petr' . \str_repeat('</b>', 20000)],
            'comment' => ['Petr <!--' . \str_repeat('- ', 100000) . '-->'],
            'tags not closed' => ['Petr ' . \str_repeat('<b ', 20000)],
            'comments not closed' => ['Petr ' . \str_repeat('<!-- ', 5000)],
            'notes' => ['Petr ' . \str_repeat('(a) [b] ', 20000)],
            'notes not closed' => ['Petr ' . \str_repeat('(a (b) ', 20000)],
        ];
    }

    /**
     * @test
     */
    public function Language_gets_neither_tags_nor_notes(): void
    {
        $language = new class() implements Language {
            /** @var list<string> */
            public array $names = [];

            public function toVocative(string $name): string
            {
                $this->names[] = $name;

                return $name;
            }

            public function getGender(string $name): ?Gender
            {
                $this->names[] = $name;

                return null;
            }
        };
        $this->createConverterOf($language)->findAndReplace(
            '[<strong>Petar</strong>|vocative] [Petar (VIP)|vocative] [Petar [VIP]|vocative] [<i title="(a)">Petar</i>|vocative]'
        );

        self::assertSame(\array_fill(0, 8, 'Petar'), $language->names);
    }
}
