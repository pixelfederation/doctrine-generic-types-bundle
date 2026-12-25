<?php

declare(strict_types=1);

namespace PixelFederation\DoctrineGenericTypesBundle;

use Override;
use PixelFederation\DoctrineGenericTypesBundle\DependencyInjection\RegisterGenericTypesPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Symfony 7.4 initializes the inherited bundle properties lazily.
 *
 * @psalm-suppress DeprecatedInterface
 * @psalm-suppress MissingConstructor
 */
final class PixelFederationDoctrineGenericTypesBundle extends Bundle
{
    #[Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // Run after autoconfiguration and before DoctrineBundle collects DBAL types at priority -10.
        $container->addCompilerPass(new RegisterGenericTypesPass(), priority: -5);
    }
}
