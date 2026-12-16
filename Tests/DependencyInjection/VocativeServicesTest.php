<?php
namespace Granam\MauticVocative\Tests\DependencyInjection;

use Granam\MauticVocative\DependencyInjection\VocativeServices;
use Granam\MauticVocative\EventListener\ConfigSubscriber;
use Granam\MauticVocative\Language\LanguageResolver;
use Granam\MauticVocative\Tests\CzechLanguage;
use Granam\MauticVocative\Tests\GranamTestWithMockery;
use Granam\MauticVocative\Tests\PrefixingLanguage;
use Mautic\ConfigBundle\ConfigEvents;
use Mautic\ConfigBundle\Event\ConfigBuilderEvent;
use Mautic\CoreBundle\Event\TokenReplacementEvent;
use Mautic\CoreBundle\Helper\BundleHelper;
use Mautic\CoreBundle\Helper\CoreParametersHelper;
use Mautic\DynamicContentBundle\DynamicContentEvents;
use Mautic\EmailBundle\EmailEvents;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\EventDispatcher\DependencyInjection\RegisterListenersPass;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Form\Forms;
use Symfony\Component\Form\PreloadedExtension;

class VocativeServicesTest extends GranamTestWithMockery
{
    /**
     * @test
     */
    public function Plugins_work_side_by_side(): void
    {
        $container = $this->createContainer(['cs' => CzechLanguage::class, 'eo' => PrefixingLanguage::class], 'eo');
        $dispatcher = $container->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcher::class, $dispatcher);
        $listenerCounts = [
            EmailEvents::EMAIL_ON_SEND => 6,
            EmailEvents::EMAIL_ON_DISPLAY => 2,
            DynamicContentEvents::TOKEN_REPLACEMENT => 2,
            ConfigEvents::CONFIG_ON_GENERATE => 2,
        ];
        foreach ($listenerCounts as $eventName => $listenerCount) {
            self::assertCount($listenerCount, $dispatcher->getListeners($eventName), $eventName);
        }

        $event = new TokenReplacementEvent('[Karel|vocative], [Karel|vocative_cs]');
        $dispatcher->dispatch($event, DynamicContentEvents::TOKEN_REPLACEMENT);
        self::assertSame('ho Karel, Karle', $event->getContent());
    }

    /**
     * @test
     */
    public function Main_language_can_be_set_with_more_plugins(): void
    {
        $container = $this->createContainer(['cs' => CzechLanguage::class, 'eo' => PrefixingLanguage::class], null);
        $forms = $this->getConfigForms($container);
        self::assertSame([ConfigSubscriber::FORM_ALIAS], \array_keys($forms));
        $form = $forms[ConfigSubscriber::FORM_ALIAS];
        self::assertSame([LanguageResolver::MAIN_LANGUAGE_SETTING => null], $form['parameters']);

        $type = $container->get('plugin.vocative_cs.main_language_type');
        $factory = Forms::createFormFactoryBuilder()->addExtension(new PreloadedExtension([$type], []))->getFormFactory();
        $submitted = $factory->create($form['formType'], $form['parameters']);
        $field = $submitted->get(LanguageResolver::MAIN_LANGUAGE_SETTING);
        self::assertSame(['Czech' => 'cs', 'Esperanto' => 'eo'], $field->getConfig()->getOption('choices'));
        $submitted->submit([LanguageResolver::MAIN_LANGUAGE_SETTING => 'eo']);
        self::assertTrue($submitted->isValid());
        self::assertSame([LanguageResolver::MAIN_LANGUAGE_SETTING => 'eo'], $submitted->getData());
    }

    /**
     * @test
     */
    public function There_is_nothing_to_set_with_a_single_plugin(): void
    {
        self::assertSame([], $this->getConfigForms($this->createContainer(['cs' => CzechLanguage::class], null)));
    }

    /** @return array<string, mixed> */
    private function getConfigForms(ContainerBuilder $container): array
    {
        $dispatcher = $container->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcher::class, $dispatcher);
        $event = new ConfigBuilderEvent($this->mockery(BundleHelper::class));
        $dispatcher->dispatch($event, ConfigEvents::CONFIG_ON_GENERATE);

        return $event->getForms();
    }

    /** @param array<string, class-string<\Granam\MauticVocative\Language\Language>> $languages */
    private function createContainer(array $languages, ?string $mainLanguage): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->register('event_dispatcher', EventDispatcher::class)->setPublic(true);
        $container->register('mautic.helper.core_parameters', CoreParametersHelper::class)->setSynthetic(true);
        $container->addCompilerPass(new RegisterListenersPass());
        $instanceof = [];
        $configurator = new ContainerConfigurator(
            $container,
            new PhpFileLoader($container, new FileLocator(__DIR__)),
            $instanceof,
            __FILE__,
            __FILE__
        );
        foreach ($languages as $code => $class) {
            VocativeServices::register($configurator, $code, $class);
        }
        $container->compile();
        $coreParametersHelper = $this->mockery(CoreParametersHelper::class);
        $coreParametersHelper->shouldReceive('get')->with(LanguageResolver::MAIN_LANGUAGE_SETTING)->andReturn($mainLanguage);
        $coreParametersHelper->shouldReceive('get')->with('locale')->andReturn('en_US');
        $container->set('mautic.helper.core_parameters', $coreParametersHelper);

        return $container;
    }
}
