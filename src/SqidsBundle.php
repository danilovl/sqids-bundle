<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle;

use Danilovl\SqidsBundle\DependencyInjection\SqidsExtension;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class SqidsBundle extends Bundle
{
    public function getContainerExtension(): SqidsExtension
    {
        return new SqidsExtension;
    }
}
