<?php

namespace Hgabka\Doctrine\Translatable;

use Doctrine\Common\Collections\Collection;

/**
 * Interface for translatable entities
 *
 * @template TTranslation of TranslationInterface
 */
interface TranslatableInterface
{
    /**
     * @return Collection<int|string, TTranslation> the translations, by their locale
     */
    public function getTranslations(): Collection;

    /**
     * @param TTranslation $translation
     *
     * @return $this
     */
    public function addTranslation(TranslationInterface $translation): self;

    /**
     * @param TTranslation $translation
     *
     * @return $this
     */
    public function removeTranslation(TranslationInterface $translation): self;
}
