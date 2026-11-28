<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Suite\Unit\ParamConverter;

use Danilovl\SqidsBundle\Interfaces\SqidsServiceInterface;
use Danilovl\SqidsBundle\ParamConverter\SqidsParamConverter;
use Danilovl\SqidsBundle\Request\SqidsRequestDecoder;
use Danilovl\SqidsBundle\Tests\Support\Factory\SqidsServiceFactory;
use Danilovl\SqidsBundle\Tests\Support\Mock\Dto\FilterDto;
use Danilovl\SqidsBundle\Tests\Support\Mock\Entity\{
    Article,
    User
};
use Doctrine\Persistence\{
    ManagerRegistry,
    ObjectManager
};
use Doctrine\Persistence\Mapping\ClassMetadata;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

class SqidsParamConverterTest extends TestCase
{
    private SqidsServiceInterface $sqidsService;

    protected function setUp(): void
    {
        $this->sqidsService = SqidsServiceFactory::getSqidsService();
    }

    public function testEntityIdDecoded(): void
    {
        $converter = $this->createConverter();
        $hash = $this->sqidsService->encode([5]);
        $request = new Request(attributes: ['id' => $hash]);
        $argument = new ArgumentMetadata('user', User::class, false, false, null);

        $result = $converter->resolve($request, $argument);
        $id = $request->attributes->get('id');

        $this->assertSame([], $result);
        $this->assertSame(5, $id);
    }

    public function testEntityArgumentNameDecoded(): void
    {
        $converter = $this->createConverter();
        $hash = $this->sqidsService->encode([5]);
        $request = new Request(attributes: ['user' => $hash]);
        $argument = new ArgumentMetadata('user', User::class, false, false, null);

        $converter->resolve($request, $argument);
        $user = $request->attributes->get('user');

        $this->assertSame(5, $user);
    }

    public function testRegistryIdentifiersUsed(): void
    {
        $managerRegistry = $this->createManagerRegistry(['uuid']);
        $converter = $this->createConverter($managerRegistry);
        $hash = $this->sqidsService->encode([7]);
        $request = new Request(attributes: ['uuid' => $hash, 'id' => $hash]);
        $argument = new ArgumentMetadata('user', User::class, false, false, null);

        $converter->resolve($request, $argument);
        $uuid = $request->attributes->get('uuid');
        $id = $request->attributes->get('id');

        $this->assertSame(7, $uuid);
        $this->assertSame($hash, $id);
    }

    public function testRegistryWithoutManagerSkips(): void
    {
        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagerForClass')->willReturn(null);
        $converter = $this->createConverter($managerRegistry);
        $hash = $this->sqidsService->encode([7]);
        $request = new Request(attributes: ['id' => $hash]);
        $argument = new ArgumentMetadata('user', User::class, false, false, null);

        $converter->resolve($request, $argument);
        $id = $request->attributes->get('id');

        $this->assertSame($hash, $id);
    }

    public function testMappedSuperclassIdDecoded(): void
    {
        $converter = $this->createConverter();
        $hash = $this->sqidsService->encode([9]);
        $request = new Request(attributes: ['id' => $hash]);
        $argument = new ArgumentMetadata('article', Article::class, false, false, null);

        $converter->resolve($request, $argument);
        $id = $request->attributes->get('id');

        $this->assertSame(9, $id);
    }

    public function testTwoEntitiesDecodeIdOnce(): void
    {
        $sqidsService = SqidsServiceFactory::getDefaultSqidsService();
        $decoder = new SqidsRequestDecoder($sqidsService);
        $converter = new SqidsParamConverter(true, $decoder);
        $hash = $sqidsService->encode([48]);
        $request = new Request(attributes: ['id' => $hash]);
        $userArgument = new ArgumentMetadata('user', User::class, false, false, null);
        $articleArgument = new ArgumentMetadata('article', Article::class, false, false, null);

        $converter->resolve($request, $userArgument);
        $converter->resolve($request, $articleArgument);
        $id = $request->attributes->get('id');

        $this->assertSame(48, $id);
    }

    #[DataProvider('provideScalarArgumentDecodedCases')]
    public function testScalarArgumentDecoded(?string $type): void
    {
        $converter = $this->createConverter();
        $hash = $this->sqidsService->encode([3]);
        $request = new Request(attributes: ['id' => $hash]);
        $argument = new ArgumentMetadata('id', $type, false, false, null);

        $converter->resolve($request, $argument);
        $id = $request->attributes->get('id');

        $this->assertSame(3, $id);
    }

    #[DataProvider('provideClassArgumentSkippedCases')]
    public function testClassArgumentSkipped(string $name, string $type): void
    {
        $converter = $this->createConverter();
        $hash = $this->sqidsService->encode([3]);
        $request = new Request(attributes: [$name => $hash, 'id' => $hash]);
        $argument = new ArgumentMetadata($name, $type, false, false, null);

        $converter->resolve($request, $argument);
        $value = $request->attributes->get($name);
        $id = $request->attributes->get('id');

        $this->assertSame($hash, $value);
        $this->assertSame($hash, $id);
    }

    #[DataProvider('provideMapEntityKeysDecodedCases')]
    public function testMapEntityKeysDecoded(MapEntity $mapEntity, string $key): void
    {
        $converter = $this->createConverter();
        $hash = $this->sqidsService->encode([11]);
        $request = new Request(attributes: [$key => $hash]);
        $argument = new ArgumentMetadata('user', User::class, false, false, null, attributes: [$mapEntity]);

        $converter->resolve($request, $argument);
        $value = $request->attributes->get($key);

        $this->assertSame(11, $value);
    }

    public function testObjectAttributeSkipped(): void
    {
        $converter = $this->createConverter();
        $object = new stdClass;
        $hash = $this->sqidsService->encode([1]);
        $request = new Request(attributes: ['user' => $object, 'id' => $hash]);
        $argument = new ArgumentMetadata('user', User::class, false, false, null);

        $converter->resolve($request, $argument);
        $id = $request->attributes->get('id');

        $this->assertSame($hash, $id);
    }

    public function testDisabledDoesNothing(): void
    {
        $decoder = new SqidsRequestDecoder($this->sqidsService);
        $converter = new SqidsParamConverter(false, $decoder);
        $hash = $this->sqidsService->encode([1]);
        $request = new Request(attributes: ['id' => $hash]);
        $argument = new ArgumentMetadata('id', 'int', false, false, null);

        $converter->resolve($request, $argument);
        $id = $request->attributes->get('id');

        $this->assertSame($hash, $id);
    }

    public static function provideScalarArgumentDecodedCases(): Generator
    {
        yield 'int' => ['int'];
        yield 'untyped' => [null];
        yield 'mixed' => ['mixed'];
        yield 'string' => ['string'];
    }

    public static function provideClassArgumentSkippedCases(): Generator
    {
        yield 'dto' => ['filter', FilterDto::class];
        yield 'request' => ['request', Request::class];
        yield 'stdClass' => ['object', stdClass::class];
    }

    public static function provideMapEntityKeysDecodedCases(): Generator
    {
        yield 'mapping key' => [new MapEntity(mapping: ['id_work' => 'id']), 'id_work'];
        yield 'mapping keys' => [new MapEntity(mapping: ['slug' => 'slug', 'code' => 'code']), 'code'];
        yield 'id' => [new MapEntity(id: 'user_id'), 'user_id'];
        yield 'id list' => [new MapEntity(id: ['owner_id']), 'owner_id'];
        yield 'id placeholder' => [new MapEntity(id: ['%s_id']), 'user_id'];
    }

    private function createConverter(?ManagerRegistry $managerRegistry = null): SqidsParamConverter
    {
        $decoder = new SqidsRequestDecoder($this->sqidsService);

        return new SqidsParamConverter(
            enable: true,
            sqidsRequestDecoder: $decoder,
            managerRegistry: $managerRegistry
        );
    }

    /**
     * @param list<string> $identifierFieldNames
     */
    private function createManagerRegistry(array $identifierFieldNames): ManagerRegistry
    {
        $classMetadata = $this->createStub(ClassMetadata::class);
        $classMetadata->method('getIdentifierFieldNames')->willReturn($identifierFieldNames);

        $objectManager = $this->createStub(ObjectManager::class);
        $objectManager->method('getClassMetadata')->willReturn($classMetadata);

        $managerRegistry = $this->createStub(ManagerRegistry::class);
        $managerRegistry->method('getManagerForClass')->willReturn($objectManager);

        return $managerRegistry;
    }
}
