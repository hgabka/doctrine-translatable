<?php

namespace Hgabka\Doctrine\Translatable;

/**
 * Interface for translation entities
 *
 * @template TTranslatable of TranslatableInterface
 */
interface TranslationInterface
{
    public function getLocale(): ?string;

    /**
     * @return $this
     */
    public function setLocale(?string $locale): self;

    /**
     * @return null|TTranslatable
     */
    public function getTranslatable(): ?TranslatableInterface;

    /**
     * @param null|TTranslatable $translatable
     *
     * @return $this
     */
    public function setTranslatable(?TranslatableInterface $translatable = null): self;
}
