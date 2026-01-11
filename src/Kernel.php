<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    protected function configureContainer(ContainerConfigurator $container, LoaderInterface $loader, ContainerBuilder $builder): void
    {
        $container->import('../config/packages/*.yaml');
        $container->import('../config/packages/*.php');

        $envPackagesDir = '../config/packages/'.$this->environment;
        if (is_dir($envPackagesDir)) {
            $container->import($envPackagesDir.'/*.yaml');
            $container->import($envPackagesDir.'/*.php');
        }

        $container->import('../config/services.php');
        $envServices = '../config/services_'.$this->environment.'.php';
        if (is_file($envServices)) {
            $container->import($envServices);
        }
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $envRoutesDir = '../config/routes/'.$this->environment;
        if (is_dir($envRoutesDir)) {
            $routes->import($envRoutesDir.'/*.{php,yaml}');
        }

        $routes->import('../config/routes/*.{php,yaml}');
        $routes->import('../config/routes.yaml');
    }
}
