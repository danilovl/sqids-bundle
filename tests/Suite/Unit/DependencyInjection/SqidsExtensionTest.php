<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Suite\Unit\DependencyInjection;

use Danilovl\SqidsBundle\DependencyInjection\SqidsExtension;
use Danilovl\SqidsBundle\EventListener\KernelListener;
use Danilovl\SqidsBundle\Interfaces\SqidsServiceInterface;
use Danilovl\SqidsBundle\ParamConverter\SqidsParamConverter;
use Danilovl\SqidsBundle\Service\SqidsService;
use Danilovl\SqidsBundle\Twig\SqidsExtension as TwigSqidsExtension;
use PHPUnit\Framework\TestCase;
use Sqids\Sqids;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class SqidsExtensionTest extends TestCase
{
    public function testParametersSet(): void
    {
        $container = $this->load(['alphabet' => 'abcdef', 'min_length' => 5, 'blocklist' => [], 'enable_param_converter' => true]);

        $alphabet = $container->getParameter(SqidsExtension::PARAMETER_ALPHABET);
        $minLength = $container->getParameter(SqidsExtension::PARAMETER_MIN_LENGTH);
        $blocklist = $container->getParameter(SqidsExtension::PARAMETER_BLOCKLIST);
        $enable = $container->getParameter(SqidsExtension::PARAMETER_ENABLE_PARAM_CONVERTER);

        $this->assertSame('abcdef', $alphabet);
        $this->assertSame(5, $minLength);
        $this->assertSame([], $blocklist);
        $this->assertTrue($enable);
    }

    public function testServicesRegistered(): void
    {
        $container = $this->load([]);

        $hasSqids = $container->hasDefinition(Sqids::class);
        $hasService = $container->hasDefinition(SqidsService::class);
        $hasInterface = $container->hasAlias(SqidsServiceInterface::class);
        $hasTwigExtension = $container->hasDefinition(TwigSqidsExtension::class);
        $hasListener = $container->hasDefinition(KernelListener::class);
        $converter = $container->getDefinition(SqidsParamConverter::class);
        $converterTags = $converter->getTag('controller.argument_value_resolver');

        $this->assertTrue($hasSqids);
        $this->assertTrue($hasService);
        $this->assertTrue($hasInterface);
        $this->assertTrue($hasTwigExtension);
        $this->assertTrue($hasListener);
        $this->assertSame([['priority' => 222]], $converterTags);
    }

    public function testAlias(): void
    {
        $extension = new SqidsExtension;
        $alias = $extension->getAlias();

        $this->assertSame('danilovl_sqids', $alias);
    }

    private function load(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder;
        $extension = new SqidsExtension;
        $extension->load([$config], $container);

        return $container;
    }
}
