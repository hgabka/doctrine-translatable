<?php

namespace Hgabka\Doctrine\Translatable\Entity;

use Doctrine\Common\Collections\Collection;
use Hgabka\Doctrine\Translatable\TranslationInterface;

/**
 * The using class has the $translations collection (the mapping is provided by the Translations attribute), and
 * names its translation class with "@use TranslatableTrait<MyTranslation>".
 *
 * @template T of TranslationInterface
 */
// the trait is for the applications: nothing in the library itself uses it
// @phpstan-ignore trait.unused
trait TranslatableTrait
{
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
     * @return self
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
