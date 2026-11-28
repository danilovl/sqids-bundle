<?php declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Danilovl\SqidsBundle\EventListener\KernelListener;
use Danilovl\SqidsBundle\Interfaces\SqidsServiceInterface;
use Danilovl\SqidsBundle\ParamConverter\SqidsParamConverter;
use Danilovl\SqidsBundle\Request\SqidsRequestDecoder;
use Danilovl\SqidsBundle\Service\SqidsService;
use Sqids\Sqids;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
        ->autowire()
        ->public();

    $services->set(Sqids::class)
        ->private()
        ->arg('$alphabet', param('danilovl.sqids.alphabet'))
        ->arg('$minLength', param('danilovl.sqids.min_length'))
        ->arg('$blocklist', param('danilovl.sqids.blocklist'));

    $services->set(SqidsService::class)
        ->arg('$sqids', service(Sqids::class));

    $services->alias(SqidsServiceInterface::class, SqidsService::class)
        ->public();

    $services->set(SqidsRequestDecoder::class)
        ->private();

    $managerRegistry = service('doctrine')->ignoreOnInvalid();

    // before EntityValueResolver (110), it only rewrites request attributes
    $services->set(SqidsParamConverter::class)
        ->arg('$enable', param('danilovl.sqids.enable_param_converter'))
        ->arg('$managerRegistry', $managerRegistry)
        ->tag('controller.argument_value_resolver', ['priority' => 222]);

    $services->set(KernelListener::class)
        ->autoconfigure()
        ->arg('$enable', param('danilovl.sqids.enable_param_converter'));
};
