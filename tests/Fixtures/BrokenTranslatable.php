<?php

namespace Hgabka\Doctrine\Translatable\Tests\Fixtures;

use Hgabka\Doctrine\Translatable\Entity\TranslatableTrait;
use Hgabka\Doctrine\Translatable\TranslatableInterface;

/** Translatable without a #[Translations] property. */
class BrokenTranslatable implements TranslatableInterface
{
    use TranslatableTrait;

    private ?string $currentLocale = null;
}
