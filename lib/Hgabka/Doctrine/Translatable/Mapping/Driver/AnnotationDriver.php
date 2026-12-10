<?php

namespace Hgabka\Doctrine\Translatable\Mapping\Driver;

use Doctrine\Common\Annotations\Reader;
use Hgabka\Doctrine\Translatable\Annotation\CurrentLocale;
use Hgabka\Doctrine\Translatable\Annotation\FallbackLocale;
use Hgabka\Doctrine\Translatable\Annotation\Locale;
use Hgabka\Doctrine\Translatable\Annotation\Translatable;
use Hgabka\Doctrine\Translatable\Annotation\Translations;
use Hgabka\Doctrine\Translatable\Mapping\PropertyMetadata;
use Hgabka\Doctrine\Translatable\Mapping\TranslatableMetadata;
use Hgabka\Doctrine\Translatable\Mapping\TranslationMetadata;
use Hgabka\Doctrine\Translatable\TranslatableInterface;
use Hgabka\Doctrine\Translatable\TranslationInterface;
use Metadata\ClassMetadata;
use Metadata\Driver\DriverInterface;
use ReflectionClass;
use ReflectionException;

/**
 * Load translation metadata from annotations
 */
readonly class AnnotationDriver implements DriverInterface
{
    public function __construct(private Reader $reader)
    {
    }

    /**
     * @param ReflectionClass<object> $class
     *
     * @throws ReflectionException
     */
    public function loadMetadataForClass(ReflectionClass $class): ?ClassMetadata
    {
        if ($class->implementsInterface(TranslatableInterface::class)) {
            return $this->loadTranslatableMetadata($class);
        }

        if ($class->implementsInterface(TranslationInterface::class)) {
            return $this->loadTranslationMetadata($class);
        }

        return null;
    }

    /**
     * Load metadata for a translatable class
     *
     * @param ReflectionClass<object> $class
     *
     * @return TranslatableMetadata
     */
    private function loadTranslatableMetadata(ReflectionClass $class): TranslatableMetadata
    {
        $classMetadata = new TranslatableMetadata($class->name);

        foreach ($class->getProperties() as $property) {
            if ($property->class !== $class->name) {
                continue;
            }

            $propertyMetadata = new PropertyMetadata($class->name, $property->getName());
            $targetEntity = $class->name . 'Translation';

            if ($this->reader->getPropertyAnnotation($property, CurrentLocale::class)) {
                $classMetadata->currentLocale = $propertyMetadata;
                $classMetadata->addPropertyMetadata($propertyMetadata);
            }

            if ($this->reader->getPropertyAnnotation($property, FallbackLocale::class)) {
                $classMetadata->fallbackLocale = $propertyMetadata;
                $classMetadata->addPropertyMetadata($propertyMetadata);
            }

            if ($annot = $this->reader->getPropertyAnnotation($property, Translations::class)) {
                $classMetadata->targetEntity = $annot->targetEntity ?? $targetEntity;
                $classMetadata->translations = $propertyMetadata;
                $classMetadata->addPropertyMetadata($propertyMetadata);
            }
        }

        return $classMetadata;
    }

    /**
     * Load metadata for a translation class
     *
     * @param ReflectionClass<object> $class
     *
     * @return TranslationMetadata
     */
    private function loadTranslationMetadata(ReflectionClass $class): TranslationMetadata
    {
        $classMetadata = new TranslationMetadata($class->name);

        foreach ($class->getProperties() as $property) {
            if ($property->class !== $class->name) {
                continue;
            }

            $propertyMetadata = new PropertyMetadata($class->name, $property->getName());
            $targetEntity = str_ends_with($class->name, 'Translation') ? substr($class->name, 0, -11) : null;

            if ($annot = $this->reader->getPropertyAnnotation($property, Translatable::class)) {
                $classMetadata->targetEntity = $annot->targetEntity ?? $targetEntity;
                $classMetadata->referencedColumnName = $annot->referencedColumnName;
                $classMetadata->translatable = $propertyMetadata;
                $classMetadata->addPropertyMetadata($propertyMetadata);
            }

            if ($this->reader->getPropertyAnnotation($property, Locale::class)) {
                $classMetadata->locale = $propertyMetadata;
                $classMetadata->addPropertyMetadata($propertyMetadata);
            }
        }

        return $classMetadata;
    }
}
