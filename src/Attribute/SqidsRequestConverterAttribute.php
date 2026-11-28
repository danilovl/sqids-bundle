<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\Attribute;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
class SqidsRequestConverterAttribute
{
    /**
     * @param list<string> $requestAttributesKeys
     */
    public function __construct(public array $requestAttributesKeys) {}
}
