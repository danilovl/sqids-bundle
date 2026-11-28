<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Support\Mock\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class User
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id = 0;
}
