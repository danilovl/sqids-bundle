<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Support\Mock\Controller;

use Symfony\Component\HttpFoundation\{
    JsonResponse,
    Request
};

class ResponseFactory
{
    /**
     * Returns the request attributes with their PHP types, so tests see whether a value was decoded.
     *
     * @param list<string> $keys
     */
    public static function attributes(Request $request, array $keys): JsonResponse
    {
        $data = [];

        foreach ($keys as $key) {
            $data[$key] = $request->attributes->get($key);
        }

        return new JsonResponse($data);
    }
}
