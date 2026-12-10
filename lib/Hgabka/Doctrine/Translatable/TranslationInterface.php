<?php

namespace Hgabka\Doctrine\Translatable;

/**
 * Interface for translation entities
 */
interface TranslationInterface
{
    public function getLocale(): ?string;

    public function setLocale(?string $locale): self;

    public function getTranslatable(): ?TranslatableInterface;

    public function setTranslatable(?TranslatableInterface $translatable = null): self;
}
