<?php

namespace Hgabka\Doctrine\Translatable\Entity;

use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Hgabka\Doctrine\Translatable\TranslatableInterface;
use Hgabka\Doctrine\Translatable\TranslationInterface;

/**
 * @ORM\MappedSuperclass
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
     * @var Collection<string, TranslationInterface>
     */
    protected Collection $translations;

    /**
     * Get the translations
     *
     * @return Collection<string, TranslationInterface>
     */
    public function getTranslations(): Collection
    {
        return $this->translations;
    }

    /**
     * Add a translation
     *
     * @param TranslationInterface $translation
     *
     * @return self
     */
    public function addTranslation(TranslationInterface $translation): self
    {
        if (!$this->translations->contains($translation)) {
            $this->translations[$translation->getLocale()] = $translation;
            $translation->setTranslatable($this);
        }

        return $this;
    }

    /**
     * Remove a translation
     *
     * @param TranslationInterface $translation
     *
     * @return self
     */
    public function removeTranslation(TranslationInterface $translation): self
    {
        if ($this->translations->removeElement($translation)) {
            $translation->setTranslatable();
        }

        return $this;
    }
}
