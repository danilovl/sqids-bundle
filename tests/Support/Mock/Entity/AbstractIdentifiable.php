<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Support\Mock\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\MappedSuperclass]
abstract class AbstractIdentifiable
{
    #[ORM\Id]
    #[ORM\Column]
    private int $id = 0;

    public function getId(): int
    {
        return $this->id;
    }
}
