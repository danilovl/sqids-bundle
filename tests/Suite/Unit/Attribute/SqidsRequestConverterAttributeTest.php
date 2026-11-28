<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Tests\Suite\Unit\Attribute;

use Attribute;
use Danilovl\SqidsBundle\Attribute\SqidsRequestConverterAttribute;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class SqidsRequestConverterAttributeTest extends TestCase
{
    public function testTargetsClassAndMethod(): void
    {
        $reflection = new ReflectionClass(SqidsRequestConverterAttribute::class);
        $attributes = $reflection->getAttributes(Attribute::class);
        $attribute = $attributes[0]->newInstance();

        $expectedFlags = Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE;

        $this->assertSame($expectedFlags, $attribute->flags);
    }
}
