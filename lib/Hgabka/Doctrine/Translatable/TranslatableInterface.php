<?php

namespace Hgabka\Doctrine\Translatable;

/**
 * Interface for translatable entities
 */
interface TranslatableInterface
{
    public function addTranslation(TranslationInterface $translation): self;

    public function removeTranslation(TranslationInterface $translation): self;
}
