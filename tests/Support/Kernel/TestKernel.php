<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Support\Kernel;

use Danilovl\SqidsBundle\SqidsBundle;
use Danilovl\SqidsBundle\Tests\Support\Mock\Controller\{
    InvokableController,
    ScalarController
};
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed> $bundleConfig
     */
    public function __construct(
        string $environment,
        bool $debug,
        private readonly array $bundleConfig = []
    ) {
        parent::__construct($environment, $debug);
    }

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle;
        yield new TwigBundle;
        yield new SqidsBundle;
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/sqids-bundle/' . $this->getCacheKey() . '/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/sqids-bundle/' . $this->getCacheKey() . '/log';
    }

    protected function configureContainer(ContainerConfigurator $configurator): void
    {
        $frameworkConfig = [
            'test' => true,
            'secret' => 'test',
            'http_method_override' => false,
            'handle_all_throwables' => true,
            'php_errors' => ['log' => true],
            'router' => ['utf8' => true],
        ];
        $configurator->extension('framework', $frameworkConfig);

        if (count($this->bundleConfig) > 0) {
            $configurator->extension('danilovl_sqids', $this->bundleConfig);
        }

        $services = $configurator->services()
            ->defaults()
            ->autowire()
            ->autoconfigure()
            ->public();

        $services->set('logger', NullLogger::class);
        $services->set(ScalarController::class)->tag('controller.service_arguments');
        $services->set(InvokableController::class)->tag('controller.service_arguments');
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('scalar_argument', '/scalar/{id}')
            ->controller([ScalarController::class, 'argument']);

        $routes->add('scalar_attribute_argument', '/scalar-attribute/{id}')
            ->controller([ScalarController::class, 'attributeAndArgument']);

        $routes->add('attribute', '/attribute/{id_work}/{id_task}')
            ->controller([ScalarController::class, 'attribute']);

        $routes->add('raw', '/raw/{hash}')
            ->controller([ScalarController::class, 'raw']);

        $routes->add('invokable', '/invokable/{id}')
            ->controller(InvokableController::class);
    }

    private function getCacheKey(): string
    {
        return md5(serialize($this->bundleConfig)) . '_' . $this->environment;
    }
}
