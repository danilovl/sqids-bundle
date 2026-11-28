<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Support\Mock\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Article extends AbstractIdentifiable {}
