<?php

namespace Hgabka\Doctrine\Translatable\Entity;

use Countable;
use Doctrine\ORM\Mapping as ORM;
use Hgabka\Doctrine\Translatable\Annotation as Hgabka;
use Hgabka\Doctrine\Translatable\TranslatableInterface;
use ReflectionClass;
use ReflectionException;

use function count;
use function in_array;

/**
 * The using class has the $translatable property (typed with its translatable class, the mapping is provided by the
 * Translatable attribute), and names that class with "@use TranslationTrait<MyEntity>".
 *
 * @template T of TranslatableInterface
 */
// the trait is for the applications: nothing in the library itself uses it
// @phpstan-ignore trait.unused
trait TranslationTrait
{
    /**
     * @ORM\Id
     *
     * @ORM\GeneratedValue(strategy="IDENTITY")
     *
     * @ORM\Column(name="id", type="integer")
     */
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: 'integer')]
    protected ?int $id = null;

    /**
     * @ORM\Column(name="locale", type="string")
     *
     * @Hgabka\Locale
     */
    #[ORM\Column(name: 'locale', type: 'string')]
    #[Hgabka\Locale]
    protected ?string $locale = null;

    /**
     * Get the ID
     */
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Get the translatable object
     *
     * @return null|T
     */
    public function getTranslatable(): ?TranslatableInterface
    {
        return $this->translatable;
    }

    /**
     * Set the translatable object
     *
     * @param null|T $translatable
     *
     * @return self
     */
    public function setTranslatable(?TranslatableInterface $translatable = null): self
    {
        if ($this->translatable === $translatable) {
            return $this;
        }

        $old = $this->translatable;
        $this->translatable = $translatable;

        if (null !== $old) {
            $old->removeTranslation($this);
        }

        if (null !== $translatable) {
            $translatable->addTranslation($this);
        }

        return $this;
    }

    /**
     * Get the locale
     */
    public function getLocale(): ?string
    {
        return $this->locale;
    }

    /**
     * Set the locale
     *
     * @param string $locale
     *
     * @return self
     */
    public function setLocale(?string $locale): self
    {
        $this->locale = $locale;

        return $this;
    }

    /**
     * Whether this translation has no actual content filled in, besides
     * the id/locale/translatable bookkeeping fields. Used by a2lix's
     * TranslationsType to discard empty, non-required locale translations.
     *
     * @throws ReflectionException
     */
    public function isEmpty(): bool
    {
        $reflection = new ReflectionClass($this);

        foreach ($reflection->getProperties() as $property) {
            if (in_array($property->getName(), ['id', 'locale', 'translatable'], true)) {
                continue;
            }

            if (!$property->isInitialized($this)) {
                continue;
            }

            $value = $property->getValue($this);

            if (null === $value || '' === $value) {
                continue;
            }

            if ([] === $value) {
                continue;
            }

            if ($value instanceof Countable && 0 === count($value)) {
                continue;
            }

            return false;
        }

        return true;
    }
}
