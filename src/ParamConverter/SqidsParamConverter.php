<?php declare(strict_types=1);

namespace Danilovl\SqidsBundle\ParamConverter;

use Danilovl\SqidsBundle\Request\SqidsRequestDecoder;
use Doctrine\ORM\Mapping\{
    Id,
    Entity
};
use Doctrine\Persistence\ManagerRegistry;
use ReflectionClass;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

readonly class SqidsParamConverter implements ValueResolverInterface
{
    public function __construct(
        private bool $enable,
        private SqidsRequestDecoder $sqidsRequestDecoder,
        private ?ManagerRegistry $managerRegistry = null
    ) {}

    /**
     * Only rewrites request attributes, the value itself is resolved by the next resolvers.
     */
    public function resolve(Request $request, ArgumentMetadata $argument): array
    {
        if (!$this->enable) {
            return [];
        }

        $name = $argument->getName();
        $value = $request->attributes->get($name);
        if (is_object($value)) {
            return [];
        }

        $keys = $this->getRequestAttributeKeys($argument);
        $this->sqidsRequestDecoder->decode($request, $keys);

        return [];
    }

    /**
     * @return list<string>
     */
    private function getRequestAttributeKeys(ArgumentMetadata $argument): array
    {
        $name = $argument->getName();
        $type = (string) $argument->getType();

        if (!class_exists($type)) {
            return [$name];
        }

        $isEntity = $this->isEntity($type);
        if (!$isEntity) {
            return [];
        }

        $identifierKeys = $this->getIdentifierFieldNames($type);
        $mapEntityKeys = $this->getMapEntityKeys($argument);

        $keys = array_merge([$name], $identifierKeys, $mapEntityKeys);
        $keys = array_unique($keys);

        return array_values($keys);
    }

    /**
     * @param class-string $class
     */
    private function isEntity(string $class): bool
    {
        if ($this->managerRegistry !== null) {
            $manager = $this->managerRegistry->getManagerForClass($class);

            return $manager !== null;
        }

        $reflection = new ReflectionClass($class);
        $entityAttributes = $reflection->getAttributes(Entity::class);

        return count($entityAttributes) > 0;
    }

    /**
     * @param class-string $class
     * @return list<string>
     */
    private function getIdentifierFieldNames(string $class): array
    {
        $manager = $this->managerRegistry?->getManagerForClass($class);
        if ($manager !== null) {
            $metadata = $manager->getClassMetadata($class);

            return array_values($metadata->getIdentifierFieldNames());
        }

        $identifiers = [];
        $reflection = new ReflectionClass($class);

        // private properties of parent classes (mapped superclass) are not returned by getProperties()
        while ($reflection !== false) {
            foreach ($reflection->getProperties() as $property) {
                $idAttributes = $property->getAttributes(Id::class);
                if (count($idAttributes) > 0) {
                    $identifiers[] = $property->getName();
                }
            }

            $reflection = $reflection->getParentClass();
        }

        $identifiers = array_unique($identifiers);

        return array_values($identifiers);
    }

    /**
     * @return list<string>
     */
    private function getMapEntityKeys(ArgumentMetadata $argument): array
    {
        /** @var list<MapEntity> $mapEntities */
        $mapEntities = $argument->getAttributes(MapEntity::class, ArgumentMetadata::IS_INSTANCEOF);
        $mapEntity = $mapEntities[0] ?? null;
        if ($mapEntity === null) {
            return [];
        }

        $mapping = $mapEntity->mapping ?? [];
        $keys = array_keys($mapping);

        $ids = is_array($mapEntity->id) ? $mapEntity->id : [$mapEntity->id];
        $argumentName = $argument->getName();

        foreach ($ids as $id) {
            if (!is_string($id)) {
                continue;
            }

            $keys[] = str_contains($id, '%s') ? sprintf($id, $argumentName) : $id;
        }

        return $keys;
    }
}
