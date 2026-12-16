<?php
namespace Granam\MauticVocative\Tests\EventListener;

use Granam\MauticVocative\EventListener\EmailSubscriber;
use Granam\MauticVocative\Tests\CzechLanguage;
use Granam\MauticVocative\Tests\GranamTestWithMockery;
use Granam\MauticVocative\Tests\PrefixingLanguage;
use Mautic\EmailBundle\Event\EmailSendEvent;

class MorePluginsTest extends GranamTestWithMockery
{
    private const EMAIL = [
        'subject' => '[{contactfield=firstname}|vocative(lang={contactfield=preferred_locale})]',
        'content' => '<p>[{contactfield=firstname}|vocative] [{contactfield=firstname}|vocative_cs]'
            . ' [{contactfield=firstname}|vocative_eo] {subject}</p>',
        'plainText' => '[{contactfield=firstname}|vocative(lang=eo)]',
    ];

    private const EXPECTED = [
        'cs_CZ' => ['Karle', '<p>Karle Karle ho Karel Karle</p>', 'ho Karel'],
        'eo' => ['ho Karel', '<p>Karle Karle ho Karel ho Karel</p>', 'ho Karel'],
        '' => ['Karle', '<p>Karle Karle ho Karel Karle</p>', 'ho Karel'],
        'de' => ['Karel', '<p>Karle Karle ho Karel Karel</p>', 'ho Karel'],
    ];

    /**
     * @test
     * @dataProvider providePluginOrder
     * @param list<string> $pluginOrder
     */
    public function Every_recipient_of_a_batch_gets_own_language(array $pluginOrder): void
    {
        $templates = [];
        foreach (self::EXPECTED as $locale => $expected) {
            $event = new class(null, $this->getArguments($locale)) extends EmailSendEvent {
                public function inTokenizationMode(): bool
                {
                    return true;
                }
            };
            $this->runPlugins($pluginOrder, $event);
            $template = [$event->getSubject(), $event->getContent(), $event->getPlainText()];
            $templates[] = $template;
            $tokens = $event->getTokens();
            \ksort($tokens); // a transport can replace them in any order
            self::assertSame($expected, \str_ireplace(\array_keys($tokens), $tokens, $template), "locale '$locale'");
        }
        self::assertCount(1, \array_unique($templates, \SORT_REGULAR), 'One email is sent to the whole batch');
    }

    /**
     * @test
     * @dataProvider providePluginOrder
     * @param list<string> $pluginOrder
     */
    public function Single_recipient_gets_own_language(array $pluginOrder): void
    {
        foreach (self::EXPECTED as $locale => $expected) {
            $arguments = \str_replace('{subject}', '', self::EMAIL) + $this->getArguments($locale);
            $event = new EmailSendEvent(null, $arguments);
            $this->runPlugins($pluginOrder, $event);
            $tokens = $event->getTokens();
            $expected[1] = '<p>Karle Karle ho Karel </p>';
            self::assertSame($expected, \str_ireplace(
                \array_keys($tokens),
                $tokens,
                [$event->getSubject(), $event->getContent(), $event->getPlainText()]
            ), "locale '$locale'");
        }
    }

    /** @return array<string, array{list<string>}> */
    public static function providePluginOrder(): array
    {
        return ['main language first' => [['cs', 'eo']], 'main language last' => [['eo', 'cs']]];
    }

    /** @return array<string, mixed> */
    private function getArguments(string $locale): array
    {
        return self::EMAIL + ['tokens' => [
            '{contactfield=firstname}' => 'Karel',
            '{contactfield=preferred_locale}' => $locale,
            '{subject}' => self::EMAIL['subject'],
        ]];
    }

    /** @param list<string> $pluginOrder */
    private function runPlugins(array $pluginOrder, EmailSendEvent $event): void
    {
        $languages = ['cs' => new CzechLanguage(), 'eo' => new PrefixingLanguage()];
        foreach ($pluginOrder as $code) {
            $converter = $this->createConverterOf($languages[$code], $code, ['cs', 'eo'], 'cs');
            (new EmailSubscriber($converter))->onEmailGenerate($event);
        }
    }
}
