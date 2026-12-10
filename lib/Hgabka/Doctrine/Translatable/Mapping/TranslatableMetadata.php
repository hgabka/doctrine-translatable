<?php

namespace Hgabka\Doctrine\Translatable\Mapping;

use InvalidArgumentException;
use Metadata\MergeableClassMetadata;
use Metadata\MergeableInterface;

/**
 * Class metadata for translatable entities
 *
 * @see MergeableClassMetadata
 */
class TranslatableMetadata extends MergeableClassMetadata
{
    /**
     * @var array<string, PropertyMetadata>
     */
    public $propertyMetadata = [];

    public ?string $targetEntity = null;

    public ?PropertyMetadata $currentLocale = null;

    public ?PropertyMetadata $fallbackLocale = null;

    public ?PropertyMetadata $translations = null;

    /**
     * Validate the metadata
     *
     * @throws MappingException
     */
    public function validate(): void
    {
        if (!$this->translations) {
            throw new MappingException(sprintf('No translations specified for %s', $this->name));
        }

        if (!$this->targetEntity) {
            throw new MappingException(sprintf('No translations targetEntity specified for %s', $this->name));
        }
    }

    public function merge(MergeableInterface $object): void
    {
        if (!$object instanceof self) {
            throw new InvalidArgumentException(sprintf('$object must be an instance of %s.', __CLASS__));
        }

        parent::merge($object);

        if ($object->targetEntity) {
            $this->targetEntity = $object->targetEntity;
        }

        if ($object->currentLocale) {
            $this->currentLocale = $object->currentLocale;
        }

        if ($object->fallbackLocale) {
            $this->fallbackLocale = $object->fallbackLocale;
        }

        if ($object->translations) {
            $this->translations = $object->translations;
        }
    }

    public function serialize(): string
    {
        return serialize([
            $this->targetEntity,
            $this->currentLocale?->name,
            $this->fallbackLocale?->name,
            $this->translations?->name,
            parent::serialize(),
        ]);
    }

    public function unserialize($str): void
    {
        [
            $this->targetEntity,
            $currentLocale,
            $fallbackLocale,
            $translations,
            $parent,
        ] = unserialize($str);

        parent::unserialize($parent);

        if ($currentLocale) {
            $this->currentLocale = $this->propertyMetadata[$currentLocale];
        }
        if ($fallbackLocale) {
            $this->fallbackLocale = $this->propertyMetadata[$fallbackLocale];
        }
        if ($translations) {
            $this->translations = $this->propertyMetadata[$translations];
        }
    }
}
