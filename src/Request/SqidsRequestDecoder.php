<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Request;

use Danilovl\SqidsBundle\Interfaces\SqidsServiceInterface;
use Symfony\Component\HttpFoundation\Request;

readonly class SqidsRequestDecoder
{
    public function __construct(private SqidsServiceInterface $sqidsService) {}

    /**
     * @param iterable<string> $keys
     */
    public function decode(Request $request, iterable $keys): void
    {
        foreach ($keys as $key) {
            $id = $request->attributes->get($key);
            // a decoded value is an int: a numeric string can be a valid sqid, so it is never decoded again
            if (!is_string($id) || $id === '') {
                continue;
            }

            $number = $this->sqidsService->decodeOne($id);
            if ($number === null) {
                continue;
            }

            $request->attributes->set($key, $number);
        }
    }
}
