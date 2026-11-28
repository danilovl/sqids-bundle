<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Suite\Unit\Service;

use Danilovl\SqidsBundle\Interfaces\SqidsServiceInterface;
use Danilovl\SqidsBundle\Service\SqidsService;
use Danilovl\SqidsBundle\Tests\Support\Factory\SqidsServiceFactory;
use Generator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sqids\Sqids;

class SqidsServiceTest extends TestCase
{
    private SqidsServiceInterface $sqidsService;

    protected function setUp(): void
    {
        $this->sqidsService = SqidsServiceFactory::getSqidsService();
    }

    /**
     * @param array<int> $numbers
     */
    #[DataProvider('provideEncodeCases')]
    public function testEncode(array $numbers, string $expected): void
    {
        $value = $this->sqidsService->encode($numbers);

        $this->assertSame($expected, $value);
    }

    /**
     * @param array<int> $expected
     */
    #[DataProvider('provideDecodeCases')]
    public function testDecode(string $id, array $expected): void
    {
        $value = $this->sqidsService->decode($id);

        $this->assertSame($expected, $value);
    }

    #[DataProvider('provideDecodeInvalidCases')]
    public function testDecodeInvalid(string $id): void
    {
        $value = $this->sqidsService->decode($id);
        $number = $this->sqidsService->decodeOne($id);

        $this->assertSame([], $value);
        $this->assertNull($number);
    }

    public function testNonCanonicalIdRejected(): void
    {
        $sqids = new Sqids(alphabet: SqidsServiceFactory::ALPHABET, minLength: SqidsServiceFactory::MIN_LENGTH);
        $rawNumbers = $sqids->decode('snDrTH0ufa');
        $numbers = $this->sqidsService->decode('snDrTH0ufa');

        $this->assertSame([1], $rawNumbers);
        $this->assertSame([], $numbers);
    }

    public function testOverflowIdRejected(): void
    {
        $id = str_repeat('Z', 30);
        $numbers = $this->sqidsService->decode($id);

        $this->assertSame([], $numbers);
    }

    public function testEncodeOneAndDecodeOne(): void
    {
        $id = $this->sqidsService->encodeOne(283);
        $number = $this->sqidsService->decodeOne($id);

        $this->assertSame('XrjKdLuUsp', $id);
        $this->assertSame(283, $number);
    }

    public function testDecodeOneRejectsSeveral(): void
    {
        $number = $this->sqidsService->decodeOne('YBo35EfsYq');

        $this->assertNull($number);
    }

    public function testMinLengthApplied(): void
    {
        $id = $this->sqidsService->encodeOne(0);
        $length = mb_strlen($id);

        $this->assertGreaterThanOrEqual(SqidsServiceFactory::MIN_LENGTH, $length);
    }

    public function testOtherAlphabetGivesOtherId(): void
    {
        $otherService = SqidsServiceFactory::getDefaultSqidsService();
        $id = $this->sqidsService->encodeOne(1);
        $otherId = $otherService->encodeOne(1);
        $decoded = $otherService->decode($id);

        $this->assertNotSame($id, $otherId);
        $this->assertNotSame([1], $decoded);
    }

    public function testNumericStringCanBeValidId(): void
    {
        $sqidsService = SqidsServiceFactory::getDefaultSqidsService();
        $decoded = $sqidsService->decode('48');

        $this->assertSame([40], $decoded);
    }

    public function testBlocklistWordSkipped(): void
    {
        $sqids = new Sqids(blocklist: []);
        $blockedId = $sqids->encode([1]);
        $blockedSqids = new Sqids(blocklist: [$blockedId]);
        $sqidsService = new SqidsService($blockedSqids);
        $id = $sqidsService->encodeOne(1);
        $number = $sqidsService->decodeOne($id);
        $blockedNumbers = $sqidsService->decode($blockedId);

        $this->assertNotSame($blockedId, $id);
        $this->assertSame(1, $number);
        $this->assertSame([], $blockedNumbers);
    }

    public function testNegativeNumberThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->sqidsService->encode([-1]);
    }

    public static function provideEncodeCases(): Generator
    {
        yield [[1], 'snDrTH0ufh'];
        yield [[283], 'XrjKdLuUsp'];
        yield [[93_835], 'rpFbSsbBwg'];
        yield [[333, 7_777], 'YBo35EfsYq'];
        yield [[333, 48_932, 942_380], 'O0tkniIvp8kb'];
        yield [[0], '8Mlq5AzdxZ'];
        yield [[], ''];
    }

    public static function provideDecodeCases(): Generator
    {
        yield ['snDrTH0ufh', [1]];
        yield ['XrjKdLuUsp', [283]];
        yield ['rpFbSsbBwg', [93_835]];
        yield ['YBo35EfsYq', [333, 7_777]];
        yield ['O0tkniIvp8kb', [333, 48_932, 942_380]];
        yield ['8Mlq5AzdxZ', [0]];
    }

    public static function provideDecodeInvalidCases(): Generator
    {
        yield 'empty' => [''];
        yield 'foreign characters' => ['not-a-sqid'];
        yield 'changed padding' => ['snDrTH0ufa'];
        yield 'shorter than min length' => ['snDr'];
        yield 'numeric string' => ['48'];
    }
}
