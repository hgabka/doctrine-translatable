<?php

namespace Hgabka\Doctrine\Translatable\Mapping\Driver;

use Exception;
use Hgabka\Doctrine\Translatable\Mapping\PropertyMetadata;
use Hgabka\Doctrine\Translatable\Mapping\TranslatableMetadata;
use Hgabka\Doctrine\Translatable\Mapping\TranslationMetadata;
use SimpleXMLElement;

/**
 * @author Gonzalo Vilaseca <gvilaseca@reiss.co.uk>
 */
class XmlDriver extends FileDriver
{
    /**
     * Load metadata for a translatable class
     *
     * @param string $className
     * @param mixed  $config
     *
     * @throws Exception
     *
     * @return null|TranslatableMetadata
     */
    protected function loadTranslatableMetadata(string $className, mixed $config): ?TranslatableMetadata
    {
        if (!$config) {
            return null;
        }

        $xml = new SimpleXMLElement($config);

        $xml->registerXPathNamespace('hgabka', 'hgabka');

        $nodeList = $xml->xpath('//hgabka:translatable');
        if (0 === count($nodeList)) {
            return null;
        }

        if (1 < count($nodeList)) {
            throw new Exception('Configuration defined twice');
        }

        $node = $nodeList[0];

        $classMetadata = new TranslatableMetadata($className);

        $translatableField = (string) $node['field'];

        $propertyMetadata = new PropertyMetadata(
            $className,
            // defaults to translatable
            !empty($translatableField) ? $translatableField : 'translations'
        );

        // default targetEntity
        $targetEntity = $className . 'Translation';

        $translatableTargetEntity    = (string) $node['target-entity'];
        $classMetadata->targetEntity = !empty($translatableTargetEntity) ? $translatableTargetEntity : $targetEntity;
        $classMetadata->translations = $propertyMetadata;
        $classMetadata->addPropertyMetadata($propertyMetadata);

        $currentLocale = (string) $node['current-locale'];
        if (!empty($currentLocale)) {
            $propertyMetadata = new PropertyMetadata($className, $currentLocale);

            $classMetadata->currentLocale = $propertyMetadata;
            $classMetadata->addPropertyMetadata($propertyMetadata);
        }

        $fallbackLocale = (string) $node['fallback-locale'];
        if (!empty($fallbackLocale)) {
            $propertyMetadata = new PropertyMetadata($className, $fallbackLocale);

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
     * @throws Exception
     *
     * @return null|TranslationMetadata
     */
    protected function loadTranslationMetadata(string $className, mixed $config): ?TranslationMetadata
    {
        if (!$config) {
            return null;
        }

        $xml = new SimpleXMLElement($config);
        $xml->registerXPathNamespace('hgabka', 'hgabka');
        $nodeList = $xml->xpath('//hgabka:translatable');

        if (0 === count($nodeList)) {
            return null;
        }

        if (1 < count($nodeList)) {
            throw new Exception('Configuration defined twice');
        }

        $nodeTranslatable = $nodeList[0];
        $translatableField = (string) $nodeTranslatable['field'];
        $translatableTargetEntity = (string) $nodeTranslatable['target-entity'];
        $translatableReferencedColumnName = (string) $nodeTranslatable['referenced-column-name'] ?: 'id';
        $locale = (string) $nodeTranslatable['locale'];

        $classMetadata = new TranslationMetadata($className);

        $propertyMetadata = new PropertyMetadata(
            $className,
            // defaults to translatable
            !empty($translatableField) ? $translatableField : 'translatable'
        );

        $targetEntity = str_ends_with($className, 'Translation') ? substr($className, 0, -11) : null;

        $classMetadata->targetEntity = !empty($translatableTargetEntity) ? $translatableTargetEntity : $targetEntity;
        $classMetadata->referencedColumnName = $translatableReferencedColumnName;
        $classMetadata->translatable = $propertyMetadata;
        $classMetadata->addPropertyMetadata($propertyMetadata);

        if ($locale) {
            $propertyMetadata = new PropertyMetadata($className, $locale);

            $classMetadata->locale = $propertyMetadata;
            $classMetadata->addPropertyMetadata($propertyMetadata);
        }

        // Set to default if no locale property has been set
        if (!$classMetadata->locale) {
            $propertyMetadata = new PropertyMetadata($className, 'locale');

            $classMetadata->locale = $propertyMetadata;
            $classMetadata->addPropertyMetadata($propertyMetadata);
        }

        return $classMetadata;
    }

    /**
     * Parses the given mapping file.
     *
     * @param string $file
     *
     * @return mixed
     */
    protected function parse(string $file): string|false
    {
        return file_get_contents($file);
    }
}
