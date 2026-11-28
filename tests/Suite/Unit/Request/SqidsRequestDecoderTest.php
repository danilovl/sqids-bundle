<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Suite\Unit\Request;

use Danilovl\SqidsBundle\Request\SqidsRequestDecoder;
use Danilovl\SqidsBundle\Tests\Support\Factory\SqidsServiceFactory;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

class SqidsRequestDecoderTest extends TestCase
{
    public function testDecodesListedKeys(): void
    {
        $sqidsService = SqidsServiceFactory::getSqidsService();
        $decoder = new SqidsRequestDecoder($sqidsService);
        $request = new Request(attributes: ['id' => 'snDrTH0ufh', 'other' => 'XrjKdLuUsp']);

        $decoder->decode($request, ['id', 'missing']);

        $id = $request->attributes->get('id');
        $other = $request->attributes->get('other');
        $hasMissing = $request->attributes->has('missing');

        $this->assertSame(1, $id);
        $this->assertSame('XrjKdLuUsp', $other);
        $this->assertFalse($hasMissing);
    }

    #[DataProvider('provideNotDecodedCases')]
    public function testNotDecoded(mixed $value): void
    {
        $sqidsService = SqidsServiceFactory::getSqidsService();
        $decoder = new SqidsRequestDecoder($sqidsService);
        $request = new Request(attributes: ['id' => $value]);

        $decoder->decode($request, ['id']);

        $id = $request->attributes->get('id');

        $this->assertSame($value, $id);
    }

    public function testNumericStringNotDecodedTwice(): void
    {
        $sqidsService = SqidsServiceFactory::getDefaultSqidsService();
        $decoder = new SqidsRequestDecoder($sqidsService);
        $hash = $sqidsService->encode([48]);
        $request = new Request(attributes: ['id' => $hash]);

        $decoder->decode($request, ['id']);
        $decoder->decode($request, ['id']);

        $id = $request->attributes->get('id');

        $this->assertSame(48, $id);
    }

    public function testRepeatedKeyDecodedOnce(): void
    {
        $sqidsService = SqidsServiceFactory::getDefaultSqidsService();
        $decoder = new SqidsRequestDecoder($sqidsService);
        $hash = $sqidsService->encode([48]);
        $request = new Request(attributes: ['id' => $hash]);

        $decoder->decode($request, ['id', 'id']);

        $id = $request->attributes->get('id');

        $this->assertSame(48, $id);
    }

    public static function provideNotDecodedCases(): Generator
    {
        yield 'foreign hash' => ['notahash'];
        yield 'multi-number hash' => ['YBo35EfsYq'];
        yield 'empty string' => [''];
        yield 'int' => [48];
        yield 'null' => [null];
        yield 'array' => [['snDrTH0ufh']];
    }
}
