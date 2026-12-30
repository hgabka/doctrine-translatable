# hgabka/doctrine-translatable

Doctrine ORM kiegészítés fordítható entitásokhoz. Az elv: egy ún. *translatable* entitás tárolja a nyelvfüggetlen adatokat, a nyelvfüggő mezők pedig egy külön *translation* entitásba kerülnek (soronként egy nyelv). A kapcsolatokat (OneToMany / ManyToOne), a `locale` mezőt és az egyedi indexet (`translatable_id` + `locale`) a könyvtár automatikusan felmapeli a `loadClassMetadata` eseményen, így az entitásokban nem kell kézzel megírni őket.

Symfony integrációhoz használd a [`hgabka/doctrine-translatable-bundle`](https://github.com/hgabka/doctrine-translatable-bundle) csomagot.

## Telepítés

```bash
composer require hgabka/doctrine-translatable
```

Követelmények: PHP ≥ 8.4, `doctrine/persistence` ^4, `doctrine/collections` ^2, `doctrine/common` ^3, `jms/metadata`. Namespace: `Hgabka\Doctrine\Translatable` (PSR-0, `lib/`).

### Repók

A hgabka csomagok nem szerepelnek a Packagiten, ezért a projekt `composer.json`-jában fel kell venni a repóikat (a függőségek saját `repositories` mezőjét a Composer nem olvassa). A repók nyilvánosak, az `https` url-ekhez nem kell SSH kulcs. Aki GitHub SSH kulccsal dolgozik, használhatja a `git@github.com:hgabka/<név>.git` url-eket is. Kulcs nélkül az anonim GitHub API kérés-limit (60/óra) miatt a Composer előbb-utóbb tokent kérhet.

```json
"repositories": [
    {"type": "vcs", "url": "https://github.com/hgabka/doctrine-translatable.git"}
]
```

## Használat

### Translatable entitás

```php
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Hgabka\Doctrine\Translatable\Annotation as Hgabka;
use Hgabka\Doctrine\Translatable\Entity\TranslatableTrait;
use Hgabka\Doctrine\Translatable\TranslatableInterface;

#[ORM\Entity]
class Category implements TranslatableInterface
{
    use TranslatableTrait;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column(type: 'integer')]
    protected ?int $id = null;

    #[Hgabka\Translations(targetEntity: CategoryTranslation::class)]
    private Collection|array|null $translations = null;

    #[Hgabka\CurrentLocale]
    private ?string $currentLocale = null;

    #[Hgabka\FallbackLocale]
    private ?string $fallbackLocale = null;

    public function __construct()
    {
        $this->translations = new ArrayCollection();
    }
}
```

Az `AbstractTranslatable` ősosztály ugyanezt a `getTranslations()/addTranslation()/removeTranslation()` készletet adja trait helyett.

### Translation entitás

```php
use Hgabka\Doctrine\Translatable\Entity\TranslationTrait;
use Hgabka\Doctrine\Translatable\TranslationInterface;

#[ORM\Entity]
class CategoryTranslation implements TranslationInterface
{
    use TranslationTrait;   // id, locale, translatable getter/setter + isEmpty()

    #[ORM\Column(type: 'string', nullable: true)]
    protected ?string $title = null;

    #[Hgabka\Translatable(targetEntity: Category::class)]
    private ?TranslatableInterface $translatable = null;
}
```

Az `AbstractTranslation` ősosztály a trait megfelelője. A `TranslationTrait::isEmpty()` igaz, ha az `id`/`locale`/`translatable` mezőkön kívül minden mező üres – ezt használják az űrlapkezelők (pl. a2lix) az üres, nem kötelező nyelvek eldobására.

### Attribútumok

| Attribútum | Hol | Szerep |
|---|---|---|
| `#[Translations(targetEntity)]` | translatable entitás | a fordításokat tartalmazó gyűjtemény |
| `#[Translatable(targetEntity, referencedColumnName='id')]` | translation entitás | vissza a translatable entitásra (ManyToOne, `onDelete: CASCADE`) |
| `#[Locale]` | translation entitás | a nyelvkód mező (alapból `string(5)`) |
| `#[CurrentLocale]` | translatable entitás | betöltéskor ide kerül az aktuális nyelv |
| `#[FallbackLocale]` | translatable entitás | betöltéskor ide kerül a tartalék nyelv |

Annotation (docblock) és XML/YAML mapping driver is van (`Mapping\Driver\*`), de az attribútum (`AttributeDriver`) az elsődleges.

### TranslatableListener

`EventListener\TranslatableListener` (`#[AsDoctrineListener]` a `loadClassMetadata` és `postLoad` eseményre):

- `loadClassMetadata` – a fenti mapping kiegészítések (OneToMany `FETCH_EXTRA_LAZY`, `indexBy` a locale mezőre, `cascade: persist, remove`, `orphanRemoval`).
- `postLoad` – beállítja az entitás `currentLocale` / `fallbackLocale` mezőjét.
- `setCurrentLocale()` / `setFallbackLocale()` (alapérték mindkettőnél `en`) – Symfonyban a bundle állítja a requestből.
- `getTranslatableMetadata($class)` – a `jms/metadata` alapú metaadat (cache-elve).

## Tesztek

A `require-dev` tartalmazza a szükséges csomagokat, a hgabka bundle-ök repóit a `composer.json` `repositories` szekciója adja, így a bundle önmagában is telepíthető és tesztelhető (a `git@github.com:...` url-ekhez SSH kulcs kell, kulcs nélkül cseréld őket `https://github.com/...`-ra):

```bash
composer install
vendor/bin/phpunit
```

## 8.9.4

- Típusos driverek, metadata és filter. Javítások: az `XmlDriver` `referenced-column-name` alapértelmezése (`'id'`) egy string cast mögött halott volt; a `FileDriver` dinamikus property-t használt; a `TranslatableFilter` `trim` opcióját figyelmen kívül hagyta; halott `method_exists` ágak.

## 8.10.0

- Kódkarbantartás: típusok és docblockok, PHPStan 5-7. szint hibamentes, `new` zárójelek nélkül (PHP 8.4), importok a teljes osztálynevek helyett.

## 8.11.0

- A `TranslatableInterface` és a `TranslationInterface` generikus (`@template`), a `TranslatableInterface` a `getTranslations(): Collection` metódust is előírja. Az `addTranslation()`, `removeTranslation()`, `setLocale()` és `setTranslatable()` `@return $this`.
- A `TranslatableTrait<T>` és a `TranslationTrait<T>` sablonok: a használó osztály a `@use TranslatableTrait<MyTranslation>`, illetve `@use TranslationTrait<MyEntity>` doc-ban mondja meg a konkrét típust, így a metódusok pontos típust adnak (PHPStan 7-es szinten is hibamentes). Az `AbstractTranslatable<T>` és az `AbstractTranslation<T>` is generikus.
- **Nem visszafelé kompatibilis:** a `getTranslations()` mindig `Collection` (nem `Collection|array|null`), ezért a `$translations` property `Collection` típusú és a konstruktorban inicializált; a fordítás oldalán a `$translatable` a konkrét entitás típusú (pl. `?Article`). A nyelv nélküli fordítás hozzáfűződik a gyűjteményhez, nem `null` kulccsal kerül bele.

## 8.11.1

- A `TranslatableTrait` és a `TranslationTrait` `trait.unused` jelzése dokumentált kivétel (a trait az alkalmazásoknak készült).
- Új: GitHub Actions CI (tesztek és PHPStan 7-es szint), a fejlesztői függőségek között a vizsgált csomagokkal.
