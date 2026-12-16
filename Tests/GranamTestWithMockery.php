<?php
namespace Granam\MauticVocative\Tests;

use Granam\MauticVocative\Language\Language;
use Granam\MauticVocative\Language\LanguageResolver;
use Granam\MauticVocative\Shortcode\ShortcodeConverter;
use Granam\MauticVocative\Shortcode\ShortcodeParser;
use Mautic\CoreBundle\Helper\CoreParametersHelper;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;

class GranamTestWithMockery extends TestCase
{
    protected function tearDown(): void
    {
        \Mockery::close();
    }

    /**
     * @template MockedClass of object
     * @param class-string<MockedClass> $className
     * @return MockedClass&MockInterface
     */
    protected function mockery(string $className)
    {
        return \Mockery::mock($className);
    }

    protected function createCzechConverter(): ShortcodeConverter
    {
        return $this->createConverterOf(new CzechLanguage());
    }

    /** @param list<string> $installedLanguages */
    protected function createConverterOf(
        Language $language,
        string $languageCode = 'cs',
        array $installedLanguages = ['cs'],
        ?string $mainLanguage = null,
        string $locale = 'en_US'
    ): ShortcodeConverter
    {
        return new ShortcodeConverter(
            $language,
            $this->createLanguageResolver($languageCode, $installedLanguages, $mainLanguage, $locale),
            new ShortcodeParser()
        );
    }

    /** @param list<string> $installedLanguages */
    protected function createLanguageResolver(
        string $ownLanguage,
        array $installedLanguages,
        ?string $mainLanguage = null,
        string $locale = 'en_US'
    ): LanguageResolver
    {
        $coreParametersHelper = $this->mockery(CoreParametersHelper::class);
        $coreParametersHelper->shouldReceive('get')->with(LanguageResolver::MAIN_LANGUAGE_SETTING)->andReturn($mainLanguage);
        $coreParametersHelper->shouldReceive('get')->with('locale')->andReturn($locale);
        $factories = \array_fill_keys($installedLanguages, static fn (): \stdClass => new \stdClass());

        return new LanguageResolver($ownLanguage, new ServiceLocator($factories), $coreParametersHelper);
    }
}
