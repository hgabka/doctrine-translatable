<?php

namespace Hgabka\Doctrine\Translatable\Tests\Mapping;

use Doctrine\ORM\Mapping\Driver\AttributeDriver as OrmAttributeDriver;
use Doctrine\ORM\Mapping\Driver\SimplifiedXmlDriver;
use Doctrine\ORM\Mapping\Driver\XmlDriver as OrmXmlDriver;
use Doctrine\Persistence\Mapping\Driver\MappingDriver;
use Doctrine\Persistence\Mapping\Driver\MappingDriverChain;
use Hgabka\Doctrine\Translatable\Mapping\Driver\AttributeDriver;
use Hgabka\Doctrine\Translatable\Mapping\Driver\DoctrineAdapter;
use Hgabka\Doctrine\Translatable\Mapping\Driver\XmlDriver;
use InvalidArgumentException;
use Metadata\Driver\DriverChain;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @coversNothing
 */
class DoctrineAdapterTest extends TestCase
{
    public function testAttributeDriverIsAdapted(): void
    {
        $driver = DoctrineAdapter::getFromMetadataDriver(new OrmAttributeDriver([__DIR__]));

        $this->assertInstanceOf(AttributeDriver::class, $driver);
    }

    public function testOrmXmlDriverIsAdapted(): void
    {
        $driver = DoctrineAdapter::getFromMetadataDriver(new OrmXmlDriver([__DIR__]));

        $this->assertInstanceOf(XmlDriver::class, $driver);
    }

    public function testSimplifiedXmlDriverIsAdapted(): void
    {
        $driver = DoctrineAdapter::getFromMetadataDriver(new SimplifiedXmlDriver([__DIR__ => 'Ns']));

        $this->assertInstanceOf(XmlDriver::class, $driver);
    }

    public function testChainIsAdaptedRecursively(): void
    {
        $chain = new MappingDriverChain();
        $chain->addDriver(new OrmAttributeDriver([__DIR__]), 'Ns');

        $driver = DoctrineAdapter::getFromMetadataDriver($chain);

        $this->assertInstanceOf(DriverChain::class, $driver);
        $drivers = (new ReflectionClass($driver))->getProperty('drivers')->getValue($driver);
        $this->assertCount(1, $drivers);
        $this->assertInstanceOf(AttributeDriver::class, $drivers[0]);
    }

    public function testUnsupportedDriverThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DoctrineAdapter::getFromMetadataDriver($this->createStub(MappingDriver::class));
    }
}
