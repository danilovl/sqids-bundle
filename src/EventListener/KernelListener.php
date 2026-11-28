<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\EventListener;

use Danilovl\SqidsBundle\Attribute\SqidsRequestConverterAttribute;
use Danilovl\SqidsBundle\Request\SqidsRequestDecoder;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;

readonly class KernelListener implements EventSubscriberInterface
{
    public function __construct(
        private bool $enable,
        private SqidsRequestDecoder $sqidsRequestDecoder
    ) {}

    public function onKernelController(ControllerEvent $event): void
    {
        if (!$this->enable) {
            return;
        }

        $request = $event->getRequest();
        /** @var list<SqidsRequestConverterAttribute> $attributes */
        $attributes = $event->getAttributes(SqidsRequestConverterAttribute::class);

        foreach ($attributes as $attribute) {
            $this->sqidsRequestDecoder->decode($request, $attribute->requestAttributesKeys);
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => 'onKernelController'
        ];
    }
}
