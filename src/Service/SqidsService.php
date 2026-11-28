<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Service;

use Danilovl\SqidsBundle\Interfaces\SqidsServiceInterface;
use InvalidArgumentException;
use Sqids\SqidsInterface;

readonly class SqidsService implements SqidsServiceInterface
{
    public function __construct(private SqidsInterface $sqids) {}

    public function encode(array $numbers): string
    {
        return $this->sqids->encode($numbers);
    }

    public function decode(string $id): array
    {
        $numbers = $this->sqids->decode($id);
        if (count($numbers) === 0) {
            return [];
        }

        try {
            // a too long id overflows int and gives numbers that cannot be encoded back
            $canonicalId = $this->sqids->encode($numbers);
        } catch (InvalidArgumentException) {
            return [];
        }

        return $canonicalId === $id ? $numbers : [];
    }

    public function encodeOne(int $number): string
    {
        return $this->sqids->encode([$number]);
    }

    public function decodeOne(string $id): ?int
    {
        $numbers = $this->decode($id);

        return count($numbers) === 1 ? $numbers[0] : null;
    }
}
