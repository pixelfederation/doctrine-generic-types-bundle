<?php

declare(strict_types=1);

namespace PixelFederation\DoctrineGenericTypesBundle\Doctrine\TypeRegistry;

use Doctrine\DBAL\Types\Type;
use PixelFederation\DoctrineGenericTypesBundle\Doctrine\Type\GenericType;
use PixelFederation\DoctrineGenericTypesBundle\Value\Value;

final readonly class GenericTypeCreator
{
    public function __construct(
        private GenericTypeFactoryProvider $factoryProvider,
    ) {
    }

    /**
     * @api Called by Symfony as the factory for discovered DBAL types.
     * @param class-string<Type&GenericType> $type
     * @param class-string<Value<mixed>> $value
     */
    public function create(string $type, string $value): Type
    {
        return $this->factoryProvider->provide($type)->create($type, $value);
    }
}
