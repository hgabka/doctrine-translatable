<?php

namespace Hgabka\Doctrine\Translatable\Mapping\Driver;

use Hgabka\Doctrine\Translatable\Mapping\PropertyMetadata;
use Hgabka\Doctrine\Translatable\Mapping\TranslatableMetadata;
use Hgabka\Doctrine\Translatable\Mapping\TranslationMetadata;
use Symfony\Component\Yaml\Yaml;

/**
 * Loads translatable metadata from Yaml mapping files.
 *
 * @author Joris van de Sande <joris.van.de.sande@freshheads.com>
 */
class YamlDriver extends FileDriver
{
    /**
     * Load metadata for a translatable class
     *
     * @param string $className
     * @param mixed  $config
     *
     * @return null|TranslatableMetadata
     */
    protected function loadTranslatableMetadata(string $className, mixed $config): ?TranslatableMetadata
    {
        if (!isset($config[$className])
            || !isset($config[$className]['hgabka'])
            || !array_key_exists('translatable', $config[$className]['hgabka'])
        ) {
            return null;
        }

        $classMetadata = new TranslatableMetadata($className);

        $translatable = $config[$className]['hgabka']['translatable'] ?: [];

        $propertyMetadata = new PropertyMetadata(
            $className,
            // defaults to translatable
            $translatable['field'] ?? 'translations'
        );

        // default targetEntity
        $targetEntity = $className . 'Translation';

        $classMetadata->targetEntity = $translatable['targetEntity'] ?? $targetEntity;
        $classMetadata->translations = $propertyMetadata;
        $classMetadata->addPropertyMetadata($propertyMetadata);

        if (isset($translatable['currentLocale'])) {
            $propertyMetadata = new PropertyMetadata($className, $translatable['currentLocale']);

            $classMetadata->currentLocale = $propertyMetadata;
            $classMetadata->addPropertyMetadata($propertyMetadata);
        }

        if (isset($translatable['fallbackLocale'])) {
            $propertyMetadata = new PropertyMetadata($className, $translatable['fallbackLocale']);

            $classMetadata->fallbackLocale = $propertyMetadata;
            $classMetadata->addPropertyMetadata($propertyMetadata);
        }

        return $classMetadata;
    }

    /**
     * Load metadata for a translation class
     *
     * @param string $className
     * @param mixed  $config
     *
     * @return null|TranslationMetadata
     */
    protected function loadTranslationMetadata(string $className, mixed $config): ?TranslationMetadata
    {
        if (!isset($config[$className])
            || !isset($config[$className]['hgabka'])
            || !array_key_exists('translatable', $config[$className]['hgabka'])
        ) {
            return null;
        }

        $classMetadata = new TranslationMetadata($className);

        $translatable = $config[$className]['hgabka']['translatable'] ?: [];

        $propertyMetadata = new PropertyMetadata(
            $className,
            // defaults to translatable
            $translatable['field'] ?? 'translatable'
        );

        $targetEntity = str_ends_with($className, 'Translation') ? substr($className, 0, -11) : null;

        $classMetadata->targetEntity = $translatable['targetEntity'] ?? $targetEntity;
        $classMetadata->referencedColumnName = $translatable['referencedColumnName'] ?? 'id';
        $classMetadata->translatable = $propertyMetadata;
        $classMetadata->addPropertyMetadata($propertyMetadata);

        $locale = $translatable['locale'] ?? 'locale';
        $propertyMetadata = new PropertyMetadata($className, $locale);
        $classMetadata->locale = $propertyMetadata;
        $classMetadata->addPropertyMetadata($propertyMetadata);

        return $classMetadata;
    }

    /**
     * Parses the given mapping file.
     *
     * @param string $file
     *
     * @return mixed
     */
    protected function parse(string $file): mixed
    {
        return Yaml::parse(file_get_contents($file));
    }
}
