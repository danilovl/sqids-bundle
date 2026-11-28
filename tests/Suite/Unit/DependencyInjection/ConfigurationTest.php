<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Suite\Unit\DependencyInjection;

use Danilovl\SqidsBundle\DependencyInjection\Configuration;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sqids\Sqids;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

class ConfigurationTest extends TestCase
{
    public function testDefaults(): void
    {
        $config = $this->process([]);

        $expected = [
            'alphabet' => Sqids::DEFAULT_ALPHABET,
            'min_length' => Sqids::DEFAULT_MIN_LENGTH,
            'blocklist' => Sqids::DEFAULT_BLOCKLIST,
            'enable_param_converter' => false
        ];

        $this->assertSame($expected, $config);
    }

    public function testCustomValues(): void
    {
        $input = [
            'alphabet' => 'abc',
            'min_length' => 255,
            'blocklist' => ['word'],
            'enable_param_converter' => true
        ];

        $config = $this->process($input);

        $this->assertSame($input, $config);
    }

    public function testEmptyBlocklistKept(): void
    {
        $config = $this->process(['blocklist' => []]);

        $this->assertSame([], $config['blocklist']);
    }

    public function testNullBlocklistIsDefault(): void
    {
        $config = $this->process(['blocklist' => null]);

        $this->assertSame(Sqids::DEFAULT_BLOCKLIST, $config['blocklist']);
    }

    #[DataProvider('provideInvalidConfigCases')]
    public function testInvalidConfig(array $input): void
    {
        $this->expectException(InvalidConfigurationException::class);

        $this->process($input);
    }

    public static function provideInvalidConfigCases(): Generator
    {
        yield 'short alphabet' => [['alphabet' => 'ab']];
        yield 'repeated characters' => [['alphabet' => 'abcabc']];
        yield 'alphabet with space' => [['alphabet' => 'abc def']];
        yield 'multibyte alphabet' => [['alphabet' => 'abcdeё']];
        yield 'negative length' => [['min_length' => -1]];
        yield 'too long min length' => [['min_length' => 256]];
        yield 'blocklist not list' => [['blocklist' => 'word']];
        yield 'unknown option' => [['salt' => 'a']];
    }

    private function process(array $input): array
    {
        $processor = new Processor;
        $configuration = new Configuration;

        return $processor->processConfiguration($configuration, [$input]);
    }
}
