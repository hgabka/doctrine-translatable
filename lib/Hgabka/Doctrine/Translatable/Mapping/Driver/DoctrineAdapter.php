<?php

namespace Hgabka\Doctrine\Translatable\Mapping\Driver;

use Doctrine\Bundle\DoctrineBundle\Mapping\MappingDriver as BundleMappingDriver;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\Driver\AttributeDriver as DoctrineAttributeDriver;
use Doctrine\ORM\Mapping\Driver\SimplifiedXmlDriver;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\Persistence\Mapping\Driver\FileDriver as DoctrineFileDriver;
use Doctrine\Persistence\Mapping\Driver\MappingDriver;
use Doctrine\Persistence\Mapping\Driver\MappingDriverChain;
use Doctrine\Persistence\ObjectManager;
use InvalidArgumentException;
use Metadata\Driver\DriverChain;
use Metadata\Driver\DriverInterface;
use ReflectionClass;

/**
 * Adapt a Doctrine metadata driver
 */
class DoctrineAdapter
{
    /**
     * Create a driver from a Doctrine registry
     */
    public static function fromRegistry(ManagerRegistry $registry): DriverChain
    {
        $drivers = [];
        foreach ($registry->getManagers() as $manager) {
            $drivers[] = self::fromManager($manager);
        }

        return new DriverChain($drivers);
    }

    /**
     * Create a driver from a Doctrine object manager
     */
    public static function fromManager(ObjectManager $om): DriverInterface
    {
        if (!$om instanceof EntityManagerInterface) {
            throw new InvalidArgumentException('Cannot adapt the mapping driver of ' . $om::class . ', an ORM entity manager is required');
        }

        $driver = $om->getConfiguration()->getMetadataDriverImpl();

        return $driver instanceof BundleMappingDriver ? self::fromMetadataDriver($driver) : self::getFromMetadataDriver($driver);
    }

    public static function fromMetadataDriver(BundleMappingDriver $omDriver): DriverInterface
    {
        return self::getFromMetadataDriver($omDriver->getDriver());
    }

    /**
     * Create a driver from a Doctrine metadata driver
     */
    public static function getFromMetadataDriver(MappingDriver $omDriver): DriverInterface
    {
        if ($omDriver instanceof MappingDriverChain) {
            $drivers = [];
            foreach ($omDriver->getDrivers() as $nestedOmDriver) {
                $drivers[] = self::getFromMetadataDriver($nestedOmDriver);
            }

            return new DriverChain($drivers);
        }

        if ($omDriver instanceof DoctrineAttributeDriver) {
            return new AttributeDriver();
        }

        if ($omDriver instanceof DoctrineFileDriver) {
            $reflClass = new ReflectionClass($omDriver);

            $driverName = $reflClass->getShortName();
            if ($omDriver instanceof SimplifiedXmlDriver) {
                $driverName = str_replace('Simplified', '', $driverName);
            }

            $class = 'Hgabka\\Doctrine\\Translatable\\Mapping\\Driver\\' . $driverName;

            if (class_exists($class) && is_subclass_of($class, DriverInterface::class)) {
                return new $class($omDriver->getLocator());
            }
        }

        throw new InvalidArgumentException('Cannot adapt Doctrine driver of class ' . $omDriver::class);
    }
}
