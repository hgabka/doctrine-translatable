<?php

namespace Hgabka\Doctrine\Translatable\EventListener;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Mapping\MappingException as OrmMappingException;
use Hgabka\Doctrine\Translatable\Mapping\MappingException;
use Hgabka\Doctrine\Translatable\Mapping\TranslatableMetadata;
use Hgabka\Doctrine\Translatable\Mapping\TranslationMetadata;
use Hgabka\Doctrine\Translatable\TranslatableInterface;
use Hgabka\Doctrine\Translatable\TranslationInterface;
use Metadata\MetadataFactory;
use ReflectionClass;
use ReflectionException;
use ReflectionProperty;

#[AsDoctrineListener(event: Events::loadClassMetadata, priority: 255)]
#[AsDoctrineListener(event: Events::postLoad, priority: 255)]
class TranslatableListener
{
    /**
     * @var string Locale to use for translations
     */
    private string $currentLocale = 'en';

    /**
     * @var string Locale to use when the current locale is not available
     */
    private string $fallbackLocale = 'en';

    /**
     * @var array<string, null|TranslatableMetadata|TranslationMetadata>
     */
    private array $cache = [];

    public function __construct(private readonly MetadataFactory $metadataFactory)
    {
    }

    /**
     * Get the current locale
     *
     * @return string
     */
    public function getCurrentLocale(): string
    {
        return $this->currentLocale;
    }

    /**
     * Set the current locale
     *
     * @param string $currentLocale
     *
     * @return self
     */
    public function setCurrentLocale(string $currentLocale): self
    {
        $this->currentLocale = $currentLocale;

        return $this;
    }

    /**
     * Get the fallback locale
     *
     * @return string
     */
    public function getFallbackLocale(): string
    {
        return $this->fallbackLocale;
    }

    /**
     * Set the fallback locale
     *
     * @param string $fallbackLocale
     *
     * @return self
     */
    public function setFallbackLocale(string $fallbackLocale): self
    {
        $this->fallbackLocale = $fallbackLocale;

        return $this;
    }

    /**
     * Getter for metadataFactory
     *
     * @return MetadataFactory
     */
    public function getMetadataFactory(): MetadataFactory
    {
        return $this->metadataFactory;
    }

    /**
     * Add mapping to translatable entities
     *
     * @param LoadClassMetadataEventArgs $eventArgs
     *
     * @throws MappingException
     * @throws OrmMappingException
     * @throws ReflectionException
     */
    public function loadClassMetadata(LoadClassMetadataEventArgs $eventArgs): void
    {
        $classMetadata = $eventArgs->getClassMetadata();
        $reflClass = $classMetadata->reflClass;

        if (!$reflClass) {
            return;
        }

        if ($reflClass->implementsInterface(TranslatableInterface::class)) {
            $this->mapTranslatable($classMetadata);
        }

        if ($reflClass->implementsInterface(TranslationInterface::class)) {
            $this->mapTranslation($classMetadata);
        }
    }

    /**
     * Get translatable metadata
     *
     * @param string $className
     *
     * @throws MappingException
     * @throws ReflectionException
     *
     * @return null|TranslatableMetadata|TranslationMetadata
     */
    public function getTranslatableMetadata(string $className): TranslatableMetadata|TranslationMetadata|null
    {
        if (array_key_exists($className, $this->cache)) {
            return $this->cache[$className];
        }

        /** @var null|TranslatableMetadata|TranslationMetadata $metadata */
        $metadata = $this->metadataFactory->getMetadataForClass($className);

        if (null !== $metadata && class_exists($className) && !(new ReflectionClass($className))->isAbstract()) {
            $metadata->validate();
        }

        $this->cache[$className] = $metadata;

        return $metadata;
    }

    /**
     * Load translations
     *
     * @throws MappingException
     * @throws ReflectionException
     */
    public function postLoad(PostLoadEventArgs $args): void
    {
        $entity = $args->getObject();

        $class = $args->getObjectManager()->getClassMetadata($entity::class)->getName(); // Resolve proxy class
        $metadata = $this->getTranslatableMetadata($class);

        if ($metadata instanceof TranslatableMetadata) {
            if ($metadata->fallbackLocale) {
                $this->setReflectionPropertyValue($entity, $class, 'fallbackLocale', $this->getFallbackLocale());
            }

            if ($metadata->currentLocale) {
                $this->setReflectionPropertyValue($entity, $class, 'currentLocale', $this->getCurrentLocale());
            }
        }
    }

    /**
     * Add mapping data to a translatable entity
     *
     * @param ClassMetadata<object> $mapping
     *
     * @throws MappingException
     * @throws OrmMappingException
     * @throws ReflectionException
     */
    private function mapTranslatable(ClassMetadata $mapping): void
    {
        $metadata = $this->getTranslatableMetadata($mapping->name);

        if (!$metadata instanceof TranslatableMetadata) {
            return;
        }

        if ($metadata->targetEntity
            && $metadata->translations
            && !$mapping->hasAssociation($metadata->translations->name)
        ) {
            $targetMetadata = $this->getTranslatableMetadata($metadata->targetEntity);

            if (!$targetMetadata instanceof TranslationMetadata || !$targetMetadata->translatable || !$targetMetadata->locale) {
                return;
            }

            $mapping->mapOneToMany([
                'fieldName'     => $metadata->translations->name,
                'targetEntity'  => $metadata->targetEntity,
                'mappedBy'      => $targetMetadata->translatable->name,
                'fetch'         => ClassMetadata::FETCH_EXTRA_LAZY,
                'indexBy'       => $targetMetadata->locale->name,
                'cascade'       => ['persist', 'remove'],
                'orphanRemoval' => true,
            ]);
        }
    }

    /**
     * Add mapping data to a translation entity
     *
     * @param ClassMetadata<object> $mapping
     *
     * @throws MappingException
     * @throws OrmMappingException
     * @throws ReflectionException
     */
    private function mapTranslation(ClassMetadata $mapping): void
    {
        $metadata = $this->getTranslatableMetadata($mapping->name);

        if (!$metadata instanceof TranslationMetadata) {
            return;
        }

        // Map translatable relation
        if ($metadata->targetEntity
            && $metadata->translatable
            && !$mapping->hasAssociation($metadata->translatable->name)
        ) {
            $targetMetadata = $this->getTranslatableMetadata($metadata->targetEntity);

            if ($targetMetadata instanceof TranslatableMetadata && $targetMetadata->translations) {
                $mapping->mapManyToOne([
                    'fieldName'    => $metadata->translatable->name,
                    'targetEntity' => $metadata->targetEntity,
                    'inversedBy'   => $targetMetadata->translations->name,
                    'joinColumns'  => [[
                        'name'                 => 'translatable_id',
                        'referencedColumnName' => $metadata->referencedColumnName,
                        'onDelete'             => 'CASCADE',
                        'nullable'             => false,
                    ]],
                ]);
            }
        }

        if (!$metadata->translatable || !$metadata->locale) {
            return;
        }

        // Map locale field
        if (!$mapping->hasField($metadata->locale->name)) {
            $mapping->mapField([
                'fieldName' => $metadata->locale->name,
                'type' => 'string',
                'length' => 5,
            ]);
        }

        // Map unique index
        $columns = [
            $mapping->getSingleAssociationJoinColumnName($metadata->translatable->name),
            $metadata->locale->name,
        ];

        if (!$this->hasUniqueConstraint($mapping, $columns)) {
            $constraints = $mapping->table['uniqueConstraints'] ?? [];
            $constraints[$mapping->getTableName() . '_uniq_trans'] = [
                'columns' => $columns,
            ];

            $mapping->setPrimaryTable([
                'uniqueConstraints' => $constraints,
            ]);
        }
    }

    /**
     * Check if a unique constraint has been defined
     *
     * @param ClassMetadata<object> $mapping
     * @param list<string>          $columns
     */
    private function hasUniqueConstraint(ClassMetadata $mapping, array $columns): bool
    {
        if (!array_diff($mapping->getIdentifierColumnNames(), $columns)) {
            return true;
        }

        if (!isset($mapping->table['uniqueConstraints'])) {
            return false;
        }

        return array_any(
            $mapping->table['uniqueConstraints'],
            static fn (array $constraint): bool => !array_diff($constraint['columns'] ?? [], $columns)
        );
    }

    /**
     * @param class-string $class
     *
     * @throws ReflectionException
     */
    private function setReflectionPropertyValue(object $object, string $class, string $property, mixed $value): void
    {
        $reflection = new ReflectionProperty($class, $property);
        $reflection->setValue($object, $value);
    }
}
