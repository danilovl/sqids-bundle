<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Suite\Unit\DependencyInjection;

use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\{
    ContainerBuilder,
    Definition
};
use Symfony\Component\DependencyInjection\Loader\{
    PhpFileLoader,
    YamlFileLoader
};

/**
 * The bundle loads the YAML files; the PHP files are an equivalent alternative and must not drift apart.
 */
class PhpConfigTest extends TestCase
{
    private const string DIR_CONFIG = __DIR__ . '/../../../../src/Resources/config';

    #[DataProvider('providePhpMatchesYamlCases')]
    public function testPhpMatchesYaml(string $name): void
    {
        $yamlContainer = new ContainerBuilder;
        $yamlLoader = new YamlFileLoader($yamlContainer, new FileLocator(self::DIR_CONFIG));
        $yamlFile = $name . '.yaml';
        $yamlLoader->load($yamlFile);

        $phpContainer = new ContainerBuilder;
        $phpLoader = new PhpFileLoader($phpContainer, new FileLocator(self::DIR_CONFIG));
        $phpFile = $name . '.php';
        $phpLoader->load($phpFile);

        $yamlDefinitions = $this->describeDefinitions($yamlContainer);
        $phpDefinitions = $this->describeDefinitions($phpContainer);
        $yamlAliases = $this->describeAliases($yamlContainer);
        $phpAliases = $this->describeAliases($phpContainer);

        $this->assertNotEmpty($yamlDefinitions);
        $this->assertEquals($yamlDefinitions, $phpDefinitions);
        $this->assertSame($yamlAliases, $phpAliases);
    }

    public static function providePhpMatchesYamlCases(): Generator
    {
        yield 'services' => ['services'];
        yield 'twig' => ['twig'];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function describeDefinitions(ContainerBuilder $container): array
    {
        $definitions = [];

        foreach ($container->getDefinitions() as $id => $definition) {
            if ($definition->isSynthetic()) {
                continue;
            }

            $definitions[$id] = $this->describeDefinition($definition);
        }

        ksort($definitions);

        return $definitions;
    }

    /**
     * @return array<string, mixed>
     */
    private function describeDefinition(Definition $definition): array
    {
        return [
            'class' => $definition->getClass(),
            'public' => $definition->isPublic(),
            'autowire' => $definition->isAutowired(),
            'autoconfigure' => $definition->isAutoconfigured(),
            'arguments' => $definition->getArguments(),
            'tags' => $definition->getTags()
        ];
    }

    /**
     * @return array<string, string>
     */
    private function describeAliases(ContainerBuilder $container): array
    {
        $aliases = [];

        foreach ($container->getAliases() as $id => $alias) {
            $visibility = $alias->isPublic() ? 'public' : 'private';
            $aliases[$id] = $alias . ' ' . $visibility;
        }

        ksort($aliases);

        return $aliases;
    }
}
