<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Suite\Functional;

use Danilovl\SqidsBundle\Interfaces\SqidsServiceInterface;
use Danilovl\SqidsBundle\Service\SqidsService;
use Danilovl\SqidsBundle\Tests\Support\Factory\SqidsServiceFactory;
use Danilovl\SqidsBundle\Tests\Support\Kernel\TestKernel;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Sqids\Sqids;
use Symfony\Component\HttpFoundation\{
    Request,
    Response
};
use Twig\Environment;

class SqidsBundleTest extends TestCase
{
    /**
     * With the default alphabet '48' is itself a valid sqid, so decoding a route attribute twice gives a wrong id.
     */
    private const array CONFIG = [
        'enable_param_converter' => true
    ];

    private ?TestKernel $kernel = null;

    protected function tearDown(): void
    {
        $this->kernel?->shutdown();
        $this->kernel = null;
    }

    public function testServiceUsesConfig(): void
    {
        $container = $this->getContainer(['alphabet' => SqidsServiceFactory::ALPHABET, 'min_length' => SqidsServiceFactory::MIN_LENGTH]);
        /** @var SqidsServiceInterface $sqidsService */
        $sqidsService = $container->get(SqidsServiceInterface::class);
        $hash = $sqidsService->encode([1]);

        $this->assertInstanceOf(SqidsService::class, $sqidsService);
        $this->assertSame('snDrTH0ufh', $hash);
    }

    public function testBlocklistPassedToSqids(): void
    {
        $sqids = new Sqids(blocklist: []);
        $blockedId = $sqids->encode([1]);
        $container = $this->getContainer(['blocklist' => [$blockedId]]);
        /** @var SqidsServiceInterface $sqidsService */
        $sqidsService = $container->get(SqidsServiceInterface::class);
        $id = $sqidsService->encodeOne(1);
        $number = $sqidsService->decodeOne($id);

        $this->assertNotSame($blockedId, $id);
        $this->assertSame(1, $number);
    }

    public function testTwigFilterRegistered(): void
    {
        $bundleConfig = [
            'alphabet' => SqidsServiceFactory::ALPHABET,
            'min_length' => SqidsServiceFactory::MIN_LENGTH
        ];
        $container = $this->getContainer($bundleConfig);

        /** @var Environment $twig */
        $twig = $container->get('twig');
        $output = $twig
            ->createTemplate('{{ 1 | sqids_encode }}')
            ->render();

        $this->assertSame('snDrTH0ufh', $output);
    }

    /**
     * @param list<int> $numbers
     */
    #[DataProvider('provideDecodedRouteCases')]
    public function testDecodedRoute(string $route, array $numbers, array $expected): void
    {
        $hashes = $this->encodeEach($numbers);
        $path = vsprintf($route, $hashes);
        $data = $this->request($path);

        $this->assertSame($expected, $data);
    }

    public function testUnknownHashLeftAsIs(): void
    {
        $data = $this->request('/raw/notahash');

        $this->assertSame(['hash' => 'notahash'], $data);
    }

    public function testDisabledLeavesHash(): void
    {
        $hash = $this->encodeOne(48, []);
        $path = '/invokable/' . $hash;
        $data = $this->request($path, []);

        $this->assertSame(['id' => $hash], $data);
    }

    public static function provideDecodedRouteCases(): Generator
    {
        yield 'scalar argument' => ['/scalar/%s', [48], ['id' => 48]];
        yield 'attribute and argument' => ['/scalar-attribute/%s', [48], ['id' => 48]];
        yield 'attribute keys' => ['/attribute/%s/%s', [48, 7], ['id_work' => 48, 'id_task' => 7]];
        yield 'invokable controller' => ['/invokable/%s', [48], ['id' => 48]];
    }

    /**
     * @param array<string, mixed> $config
     */
    private function getContainer(array $config = self::CONFIG): ContainerInterface
    {
        $this->kernel?->shutdown();
        $this->kernel = new TestKernel('test', true, $config);
        $this->kernel->boot();

        /** @var ContainerInterface $testContainer */
        $testContainer = $this->kernel
            ->getContainer()
            ->get('test.service_container');

        return $testContainer;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function encodeOne(int $number, array $config = self::CONFIG): string
    {
        $container = $this->getContainer($config);
        /** @var SqidsServiceInterface $sqidsService */
        $sqidsService = $container->get(SqidsServiceInterface::class);

        return $sqidsService->encode([$number]);
    }

    /**
     * @param list<int> $numbers
     * @return list<string>
     */
    private function encodeEach(array $numbers): array
    {
        $hashes = [];

        foreach ($numbers as $number) {
            $hashes[] = $this->encodeOne($number);
        }

        return $hashes;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function request(string $path, array $config = self::CONFIG): mixed
    {
        $this->getContainer($config);
        $request = Request::create($path);
        /** @var TestKernel $kernel */
        $kernel = $this->kernel;
        $response = $kernel->handle($request);
        $statusCode = $response->getStatusCode();
        $content = (string) $response->getContent();

        $this->assertSame(Response::HTTP_OK, $statusCode, $content);

        return json_decode($content, true);
    }
}
