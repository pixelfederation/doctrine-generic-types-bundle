<?php

declare(strict_types=1);

namespace PixelFederation\DoctrineGenericTypesBundle\Tests\Integration\Doctrine;

use Doctrine\DBAL\Connection;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\Attributes\CoversClass;
use PixelFederation\DoctrineGenericTypesBundle\DependencyInjection\RegisterGenericTypesPass;
use PixelFederation\DoctrineGenericTypesBundle\Doctrine\Type\IntegerValueType;
use PixelFederation\DoctrineGenericTypesBundle\Doctrine\Type\StringValueType;
use PixelFederation\DoctrineGenericTypesBundle\Doctrine\TypeRegistry\GenericTypeCreator;
use PixelFederation\DoctrineGenericTypesBundle\Tests\TestApplication\Doctrine\Type\AgeType;
use PixelFederation\DoctrineGenericTypesBundle\Tests\TestApplication\Doctrine\Type\HeightInCmType;
use PixelFederation\DoctrineGenericTypesBundle\Tests\TestApplication\OtherValue\Age;
use PixelFederation\DoctrineGenericTypesBundle\Tests\TestApplication\Value\FirstName;
use PixelFederation\DoctrineGenericTypesBundle\Tests\TestApplication\Value\LastName;
use PixelFederation\DoctrineGenericTypesBundle\Tests\TestApplication\ValueWithoutGenericType\HeightInCm;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

#[CoversClass(RegisterGenericTypesPass::class)]
#[CoversClass(GenericTypeCreator::class)]
final class TypeRegistrationTest extends KernelTestCase
{
    public function testEachValueHasItsOwnSharedTypeOnAllConnections(): void
    {
        foreach (['default', 'secondary', 'archive'] as $name) {
            $connection = $this->connection($name);
            $types = $connection->getConfiguration()->getTypeProvider();
            $firstName = $types->get(FirstName::class);
            self::assertInstanceOf(StringValueType::class, $firstName);
            self::assertSame($firstName, $types->get(FirstName::class));
            self::assertNotSame($firstName, $types->get(LastName::class));
            self::assertEquals(new FirstName('John'), $connection->convertToPHPValue('John', FirstName::class));
            self::assertEquals(new LastName('Doe'), $connection->convertToPHPValue('Doe', LastName::class));
        }
    }

    public function testConfiguredTypeWinsOnEveryConnection(): void
    {
        foreach (['default', 'secondary', 'archive'] as $name) {
            $types = $this->connection($name)->getConfiguration()->getTypeProvider();
            self::assertInstanceOf(HeightInCmType::class, $types->get(HeightInCm::class));
        }
    }

    public function testTaggedOverrideOnlyAffectsItsOwnConnection(): void
    {
        $secondary = $this->connection('secondary')->getConfiguration()->getTypeProvider();
        $default = $this->connection('default')->getConfiguration()->getTypeProvider();

        self::assertInstanceOf(AgeType::class, $secondary->get(Age::class));
        self::assertInstanceOf(IntegerValueType::class, $default->get(Age::class));

        $archive = $this->connection('archive')->getConfiguration()->getTypeProvider();
        self::assertInstanceOf(IntegerValueType::class, $archive->get(Age::class));
    }

    private function connection(string $name): Connection
    {
        $registry = self::getContainer()->get(ManagerRegistry::class);
        self::assertInstanceOf(ManagerRegistry::class, $registry);
        $connection = $registry->getConnection($name);
        self::assertInstanceOf(Connection::class, $connection);

        return $connection;
    }
}
