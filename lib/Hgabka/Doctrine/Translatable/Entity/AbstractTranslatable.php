<?php

namespace Hgabka\Doctrine\Translatable\Entity;

use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Hgabka\Doctrine\Translatable\TranslatableInterface;
use Hgabka\Doctrine\Translatable\TranslationInterface;

/**
 * @ORM\MappedSuperclass
 *
 * @template T of TranslationInterface
 *
 * @implements TranslatableInterface<T>
 */
#[ORM\MappedSuperclass]
abstract class AbstractTranslatable implements TranslatableInterface
{
    /**
     * ID
     *
     * Mapping provided by implementation
     */
    protected ?int $id = null;

    /**
     * Translations
     *
     * Mapping provided by implementation
     *
     * @var Collection<int|string, T>
     */
    protected Collection $translations;

    /**
     * Get the translations
     *
     * @return Collection<int|string, T>
     */
    public function getTranslations(): Collection
    {
        return $this->translations;
    }

    /**
     * Add a translation
     *
     * @param T $translation
     *
     * @return $this
     */
    public function addTranslation(TranslationInterface $translation): self
    {
        if (!$this->translations->contains($translation)) {
            $locale = $translation->getLocale();
            if (null === $locale) {
                $this->translations->add($translation);
            } else {
                $this->translations->set($locale, $translation);
            }
            $translation->setTranslatable($this);
        }

        return $this;
    }

    /**
     * Remove a translation
     *
     * @param T $translation
     *
     * @return $this
     */
    public function removeTranslation(TranslationInterface $translation): self
    {
        if ($this->translations->removeElement($translation)) {
            $translation->setTranslatable();
        }

        return $this;
    }
}
