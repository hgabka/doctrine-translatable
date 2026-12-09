<?php

namespace Hgabka\Doctrine\Translatable\Mapping\Driver;

use Doctrine\Persistence\Mapping\Driver\FileLocator;
use Doctrine\Persistence\Mapping\MappingException;
use Hgabka\Doctrine\Translatable\Mapping\TranslatableMetadata;
use Hgabka\Doctrine\Translatable\Mapping\TranslationMetadata;
use Metadata\ClassMetadata;
use Metadata\Driver\DriverInterface;
use ReflectionClass;

/**
 * FileDriver provides the base methods to read mapping information from a file.
 *
 * @author Joris van de Sande <joris.van.de.sande@freshheads.com>
 */
abstract class FileDriver implements DriverInterface
{
    public function __construct(protected readonly FileLocator $locator)
    {
    }

    public function loadMetadataForClass(ReflectionClass $class): ?ClassMetadata
    {
        if ($class->implementsInterface('Hgabka\\Doctrine\\Translatable\\TranslatableInterface')) {
            return $this->loadTranslatableMetadata($class->name, $this->readMapping($class->name));
        }

        if ($class->implementsInterface('Hgabka\\Doctrine\\Translatable\\TranslationInterface')) {
            return $this->loadTranslationMetadata($class->name, $this->readMapping($class->name));
        }

        return null;
    }

    /**
     * Returns the mapping filename for the given classname.
     *
     * @param string $className
     *
     * @return null|string
     */
    protected function getMappingFile(string $className): ?string
    {
        try {
            return $this->locator->findMappingFile($className);
        } catch (MappingException) {
            return null;
        }
    }

    /**
     * Load metadata for a translatable class
     *
     * @param string $className
     * @param mixed  $config
     *
     * @return null|TranslatableMetadata
     */
    abstract protected function loadTranslatableMetadata(string $className, mixed $config): ?TranslatableMetadata;

    /**
     * Load metadata for a translation class
     *
     * @param string $className
     * @param mixed  $config
     *
     * @return null|TranslationMetadata
     */
    abstract protected function loadTranslationMetadata(string $className, mixed $config): ?TranslationMetadata;

    /**
     * Parses the given mapping file.
     *
     * @param string $file
     *
     * @return mixed
     */
    abstract protected function parse(string $file): mixed;

    /**
     * Reads the configuration for the given classname.
     *
     * @param string $className
     *
     * @return null|mixed
     */
    private function readMapping(string $className): mixed
    {
        $file = $this->getMappingFile($className);

        return $file ? $this->parse($file) : null;
    }
}
