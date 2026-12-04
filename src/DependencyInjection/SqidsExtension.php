<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\DependencyInjection;

use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class SqidsExtension extends Extension
{
    public const string PARAMETER_ALPHABET = 'danilovl.sqids.alphabet';

    public const string PARAMETER_MIN_LENGTH = 'danilovl.sqids.min_length';

    public const string PARAMETER_BLOCKLIST = 'danilovl.sqids.blocklist';

    public const string PARAMETER_ENABLE_PARAM_CONVERTER = 'danilovl.sqids.enable_param_converter';

    private const string DIR_CONFIG = '/../Resources/config';

    public function load(array $configs, ContainerBuilder $container): void
    {
        $config = $this->processConfiguration(new Configuration, $configs);

        $container->setParameter(self::PARAMETER_ALPHABET, $config['alphabet']);
        $container->setParameter(self::PARAMETER_MIN_LENGTH, $config['min_length']);
        $container->setParameter(self::PARAMETER_BLOCKLIST, $config['blocklist']);
        $container->setParameter(self::PARAMETER_ENABLE_PARAM_CONVERTER, $config['enable_param_converter']);

        $configDir = __DIR__ . self::DIR_CONFIG;
        $loader = new YamlFileLoader($container, new FileLocator($configDir));
        $loader->load('services.yaml');
        $loader->load('twig.yaml');
    }

    public function getAlias(): string
    {
        return Configuration::ALIAS;
    }
}
