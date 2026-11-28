<?php declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Danilovl\SqidsBundle\Twig\SqidsExtension;

return static function (ContainerConfigurator $container): void {
    $container->services()
        ->set(SqidsExtension::class)
        ->private()
        ->autowire()
        ->tag('twig.extension');
};
