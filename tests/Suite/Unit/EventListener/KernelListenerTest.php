<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Suite\Unit\EventListener;

use Danilovl\SqidsBundle\EventListener\KernelListener;
use Danilovl\SqidsBundle\Request\SqidsRequestDecoder;
use Danilovl\SqidsBundle\Tests\Support\Factory\SqidsServiceFactory;
use Danilovl\SqidsBundle\Tests\Support\Mock\Controller\{
    InvokableController,
    ScalarController
};
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\{
    JsonResponse,
    Request
};
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\{
    HttpKernelInterface,
    KernelEvents
};

class KernelListenerTest extends TestCase
{
    public function testMethodAttributeDecoded(): void
    {
        $listener = $this->createListener(true);
        $request = new Request(attributes: ['id_work' => 'snDrTH0ufh', 'id_task' => 'XrjKdLuUsp']);
        $controller = [new ScalarController, 'attribute'];
        $event = $this->createEvent($controller, $request);

        $listener->onKernelController($event);
        $idWork = $request->attributes->get('id_work');
        $idTask = $request->attributes->get('id_task');

        $this->assertSame(1, $idWork);
        $this->assertSame(283, $idTask);
    }

    public function testInvokableClassAttributeDecoded(): void
    {
        $listener = $this->createListener(true);
        $request = new Request(attributes: ['id' => 'snDrTH0ufh']);
        $event = $this->createEvent(new InvokableController, $request);

        $listener->onKernelController($event);
        $id = $request->attributes->get('id');

        $this->assertSame(1, $id);
    }

    public function testMethodWithoutAttributeSkipped(): void
    {
        $listener = $this->createListener(true);
        $request = new Request(attributes: ['id' => 'snDrTH0ufh']);
        $controller = [new ScalarController, 'argument'];
        $event = $this->createEvent($controller, $request);

        $listener->onKernelController($event);
        $id = $request->attributes->get('id');

        $this->assertSame('snDrTH0ufh', $id);
    }

    public function testClosureControllerSkipped(): void
    {
        $listener = $this->createListener(true);
        $request = new Request(attributes: ['id' => 'snDrTH0ufh']);
        $controller = static fn (): JsonResponse => new JsonResponse;
        $event = $this->createEvent($controller, $request);

        $listener->onKernelController($event);
        $id = $request->attributes->get('id');

        $this->assertSame('snDrTH0ufh', $id);
    }

    public function testDisabledDoesNothing(): void
    {
        $listener = $this->createListener(false);
        $request = new Request(attributes: ['id' => 'snDrTH0ufh']);
        $event = $this->createEvent(new InvokableController, $request);

        $listener->onKernelController($event);
        $id = $request->attributes->get('id');

        $this->assertSame('snDrTH0ufh', $id);
    }

    public function testSubscribesToKernelController(): void
    {
        $events = KernelListener::getSubscribedEvents();

        $this->assertSame([KernelEvents::CONTROLLER => 'onKernelController'], $events);
    }

    private function createListener(bool $enable): KernelListener
    {
        $sqidsService = SqidsServiceFactory::getSqidsService();
        $decoder = new SqidsRequestDecoder($sqidsService);

        return new KernelListener($enable, $decoder);
    }

    private function createEvent(callable $controller, Request $request): ControllerEvent
    {
        $kernel = $this->createStub(HttpKernelInterface::class);

        return new ControllerEvent($kernel, $controller, $request, HttpKernelInterface::MAIN_REQUEST);
    }
}
