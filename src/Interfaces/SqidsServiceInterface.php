<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Interfaces;

use InvalidArgumentException;
use Sqids\SqidsInterface;

interface SqidsServiceInterface extends SqidsInterface
{
    /**
     * @param array<int> $numbers non-negative integers
     * @throws InvalidArgumentException for a negative number
     */
    public function encode(array $numbers): string;

    /**
     * Returns the numbers only for the canonical id: the one encode() gives for them.
     * Sqids itself decodes any string of alphabet characters, so several ids map to the same numbers.
     *
     * @return array<int>
     */
    public function decode(string $id): array;

    public function encodeOne(int $number): string;

    /**
     * Returns null unless the id is canonical and holds exactly one number.
     */
    public function decodeOne(string $id): ?int;
}
