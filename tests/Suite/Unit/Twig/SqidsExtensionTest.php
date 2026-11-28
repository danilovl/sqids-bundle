<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Suite\Unit\Twig;

use Danilovl\SqidsBundle\Tests\Support\Factory\SqidsServiceFactory;
use Danilovl\SqidsBundle\Twig\SqidsExtension;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

class SqidsExtensionTest extends TestCase
{
    private Environment $twig;

    protected function setUp(): void
    {
        $this->twig = new Environment(new ArrayLoader, ['cache' => false]);

        $sqidsService = SqidsServiceFactory::getSqidsService();
        $sqidsExtension = new SqidsExtension($sqidsService);
        $this->twig->addExtension($sqidsExtension);
    }

    #[DataProvider('provideFiltersCases')]
    public function testFilters(string $template, string $expected): void
    {
        $output = $this->twig
            ->createTemplate($template)
            ->render();

        $this->assertSame($expected, $output);
    }

    public static function provideFiltersCases(): Generator
    {
        yield ['{{ 1 | sqids_encode }}', 'snDrTH0ufh'];
        yield ['{{ 283 | sqids_encode }}', 'XrjKdLuUsp'];
        yield ['{{ [333, 7777] | sqids_encode }}', 'YBo35EfsYq'];
        yield ['{{ [333, 48932, 942380] | sqids_encode }}', 'O0tkniIvp8kb'];
        yield ["{{ 'snDrTH0ufh' | sqids_decode | join(', ') }}", '1'];
        yield ["{{ 'XrjKdLuUsp' | sqids_decode | join(', ') }}", '283'];
        yield ["{{ 'rpFbSsbBwg' | sqids_decode | join(', ') }}", '93835'];
        yield ["{{ 'YBo35EfsYq' | sqids_decode | join(', ') }}", '333, 7777'];
        yield ["{{ 'O0tkniIvp8kb' | sqids_decode | join(', ') }}", '333, 48932, 942380'];
        yield ["{{ 'snDrTH0ufa' | sqids_decode | length }}", '0'];
        yield ['{{ 1 | sqids_encode | sqids_decode | first }}', '1'];
    }
}
