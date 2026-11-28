<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Twig;

use Danilovl\SqidsBundle\Interfaces\SqidsServiceInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class SqidsExtension extends AbstractExtension
{
    public function __construct(private readonly SqidsServiceInterface $sqidsService) {}

    public function getFilters(): array
    {
        return [
            new TwigFilter('sqids_encode', $this->encode(...)),
            new TwigFilter('sqids_decode', $this->decode(...))
        ];
    }

    /**
     * @param int|array<int> $numbers
     */
    public function encode(int|array $numbers): string
    {
        $numbers = is_int($numbers) ? [$numbers] : $numbers;

        return $this->sqidsService->encode($numbers);
    }

    /**
     * @return array<int>
     */
    public function decode(string $id): array
    {
        return $this->sqidsService->decode($id);
    }
}
