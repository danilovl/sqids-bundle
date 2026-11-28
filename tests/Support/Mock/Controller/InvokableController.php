<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Support\Mock\Controller;

use Danilovl\SqidsBundle\Attribute\SqidsRequestConverterAttribute;
use Symfony\Component\HttpFoundation\{
    JsonResponse,
    Request
};

#[SqidsRequestConverterAttribute(requestAttributesKeys: ['id'])]
class InvokableController
{
    public function __invoke(Request $request): JsonResponse
    {
        return ResponseFactory::attributes($request, ['id']);
    }
}
