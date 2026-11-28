<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\DependencyInjection;

use Sqids\Sqids;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public const string ALIAS = 'danilovl_sqids';

    private const int MIN_ALPHABET_LENGTH = 3;

    private const int MAX_MIN_LENGTH = 255;

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(self::ALIAS);
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->stringNode('alphabet')
                    ->info('Shuffle the default alphabet to get ids unique to the project.')
                    ->defaultValue(Sqids::DEFAULT_ALPHABET)
                    ->validate()
                        ->ifTrue(self::isInvalidAlphabet(...))
                        ->thenInvalid('The alphabet must contain at least 3 unique ASCII characters and no spaces, %s given.')
                    ->end()
                ->end()
                ->integerNode('min_length')
                    ->defaultValue(Sqids::DEFAULT_MIN_LENGTH)
                    ->min(0)
                    ->max(self::MAX_MIN_LENGTH)
                ->end()
                ->arrayNode('blocklist')
                    ->info('Words that never appear in ids. Not set: the Sqids default list, []: no blocklist.')
                    ->performNoDeepMerging()
                    ->beforeNormalization()
                        ->ifNull()
                        ->then(static fn (): array => Sqids::DEFAULT_BLOCKLIST)
                    ->end()
                    ->stringPrototype()->end()
                    ->defaultValue(Sqids::DEFAULT_BLOCKLIST)
                ->end()
                ->booleanNode('enable_param_converter')
                    ->defaultFalse()
                ->end()
            ->end();

        return $treeBuilder;
    }

    private static function isInvalidAlphabet(string $alphabet): bool
    {
        $length = mb_strlen($alphabet);
        if ($length !== mb_strlen($alphabet, '8bit') || str_contains($alphabet, ' ')) {
            return true;
        }

        $characters = mb_str_split($alphabet);
        $uniqueCharacters = array_unique($characters);
        $uniqueCount = count($uniqueCharacters);

        return $uniqueCount !== $length || $length < self::MIN_ALPHABET_LENGTH;
    }
}
