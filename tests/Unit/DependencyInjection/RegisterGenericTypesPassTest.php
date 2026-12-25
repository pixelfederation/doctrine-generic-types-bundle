<?php

declare(strict_types=1);

namespace PixelFederation\DoctrineGenericTypesBundle\Tests\Unit\DependencyInjection;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PixelFederation\DoctrineGenericTypesBundle\DependencyInjection\RegisterGenericTypesPass;
use PixelFederation\DoctrineGenericTypesBundle\Doctrine\Type\IntegerValueType;
use PixelFederation\DoctrineGenericTypesBundle\Tests\TestApplication\Doctrine\Type\AgeType;
use PixelFederation\DoctrineGenericTypesBundle\Tests\TestApplication\OtherValue\Age;
use Symfony\Component\DependencyInjection\ContainerBuilder;

#[CoversClass(RegisterGenericTypesPass::class)]
final class RegisterGenericTypesPassTest extends TestCase
{
    private const string DBAL_TAG = 'doctrine.dbal.type';

    /**
     * @return iterable<string, array{
     *     expectedTags: list<array{type_name: string, connection?: string}>,
     *     overrides?: array<string, array{type_name?: string, connection?: string}>,
     *     abstract?: bool,
     *     configured?: bool,
     *     hasConnections?: bool,
     * }>
     */
    public static function registrationDataProvider(): iterable
    {
        $global = ['type_name' => Age::class];
        $default = $global + ['connection' => 'default'];
        $secondary = $global + ['connection' => 'secondary'];
        $archive = $global + ['connection' => 'archive'];

        yield 'no overrides' => [
            'expectedTags' => [$global],
        ];

        yield 'global override using service ID as type name' => [
            'expectedTags' => [],
            'overrides' => [Age::class => []],
        ];

        yield 'single connection override' => [
            'expectedTags' => [$default, $archive],
            'overrides' => ['age.secondary' => $secondary],
        ];

        yield 'multiple connection overrides' => [
            'expectedTags' => [$archive],
            'overrides' => ['age.default' => $default, 'age.secondary' => $secondary],
        ];

        yield 'all connections overridden' => [
            'expectedTags' => [],
            'overrides' => ['age.default' => $default, 'age.secondary' => $secondary, 'age.archive' => $archive],
        ];

        yield 'abstract service ignored' => [
            'expectedTags' => [$global],
            'overrides' => ['age.abstract' => $global],
            'abstract' => true,
        ];

        yield 'configured type takes precedence' => [
            'expectedTags' => [],
            'configured' => true,
        ];

        yield 'missing Doctrine connections' => [
            'expectedTags' => [],
            'hasConnections' => false,
        ];
    }

    /**
     * @param list<array{type_name: string, connection?: string}> $expectedTags
     * @param array<string, array{type_name?: string, connection?: string}> $overrides
     */
    #[DataProvider('registrationDataProvider')]
    public function testRegistration(
        array $expectedTags,
        array $overrides = [],
        bool $abstract = false,
        bool $configured = false,
        bool $hasConnections = true,
    ): void {
        $container = new ContainerBuilder();
        if ($hasConnections) {
            $container->setParameter('doctrine.connections', [
                'default' => 'app.default',
                'secondary' => 'app.secondary',
                'archive' => 'app.archive',
            ]);
            $container->setParameter(
                'doctrine.dbal.connection_factory.types',
                $configured ? [Age::class => ['class' => AgeType::class]] : [],
            );
        }

        $container->register('age.discovered', IntegerValueType::class)
            ->addTag(RegisterGenericTypesPass::TAG, ['type_name' => Age::class]);

        $expectedServices = $expectedTags === [] ? [] : ['age.discovered' => $expectedTags];
        foreach ($overrides as $id => $tag) {
            $container->register($id, AgeType::class)
                ->setAbstract($abstract)
                ->addTag(self::DBAL_TAG, $tag);
            $expectedServices[$id] = [$tag];
        }

        new RegisterGenericTypesPass()->process($container);

        self::assertSame($expectedServices, $container->findTaggedServiceIds(self::DBAL_TAG));
    }
}
