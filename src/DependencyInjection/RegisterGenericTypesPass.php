<?php

declare(strict_types=1);

namespace PixelFederation\DoctrineGenericTypesBundle\DependencyInjection;

use Override;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

final class RegisterGenericTypesPass implements CompilerPassInterface
{
    public const string TAG = 'pixel_federation.doctrine_generic_types.discovered_type';

    private const string DBAL_TAG = 'doctrine.dbal.type';

    #[Override]
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasParameter('doctrine.connections')) {
            return;
        }

        /** @var array<string, string> $connections */
        $connections = $container->getParameter('doctrine.connections');
        /** @var array<string, mixed> $configured */
        $configured = $container->getParameter('doctrine.dbal.connection_factory.types');
        $overrides = $this->taggedOverrides($container);

        /** @var array<string, non-empty-list<array{type_name: string}>> $discovered */
        $discovered = $container->findTaggedServiceIds(self::TAG);
        foreach ($discovered as $id => $tags) {
            $name = $tags[0]['type_name'];
            if (isset($configured[$name])) {
                continue;
            }

            $this->registerType($container->getDefinition($id), $name, $connections, $overrides[$name] ?? []);
        }
    }

    /**
     * @return array<string, list<string|null>>
     */
    private function taggedOverrides(ContainerBuilder $container): array
    {
        $overrides = [];
        /** @var array<string, list<array{type_name?: string, connection?: string|null}>> $services */
        $services = $container->findTaggedServiceIds(self::DBAL_TAG);
        foreach ($services as $id => $tags) {
            if ($container->getDefinition($id)->isAbstract()) {
                continue;
            }

            foreach ($tags as $tag) {
                $overrides[$tag['type_name'] ?? $id][] = $tag['connection'] ?? null;
            }
        }

        return $overrides;
    }

    /**
     * @param array<string, string> $connections
     * @param list<string|null> $overrides
     */
    private function registerType(Definition $definition, string $name, array $connections, array $overrides): void
    {
        if ($overrides === []) {
            $definition->addTag(self::DBAL_TAG, ['type_name' => $name]);

            return;
        }

        // A tag without a connection applies to every connection.
        if (in_array(null, $overrides, true)) {
            return;
        }

        foreach (array_keys($connections) as $connection) {
            if (in_array($connection, $overrides, true)) {
                continue;
            }

            $definition->addTag(self::DBAL_TAG, ['type_name' => $name, 'connection' => $connection]);
        }
    }
}
