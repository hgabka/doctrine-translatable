<?php

namespace Hgabka\Doctrine\Translatable\Tests\Mapping;

use Doctrine\Persistence\Mapping\Driver\DefaultFileLocator;
use Hgabka\Doctrine\Translatable\Mapping\Driver\XmlDriver;
use Hgabka\Doctrine\Translatable\Mapping\Driver\YamlDriver;
use Hgabka\Doctrine\Translatable\Mapping\TranslatableMetadata;
use Hgabka\Doctrine\Translatable\Mapping\TranslationMetadata;
use Hgabka\Doctrine\Translatable\Tests\Fixtures\Article;
use Hgabka\Doctrine\Translatable\Tests\Fixtures\ArticleTranslation;
use Hgabka\Doctrine\Translatable\Tests\Fixtures\Plain;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

/**
 * @coversNothing
 */
class FileDriverTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/translatable-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir . '/*'));
        rmdir($this->dir);
    }

    public function testXmlMappingOfATranslatableAndItsTranslation(): void
    {
        $this->write(Article::class, 'xml', $this->xml('<hgabka:translatable field="translations" target-entity="' . ArticleTranslation::class . '"/>'));
        $this->write(ArticleTranslation::class, 'xml', $this->xml('<hgabka:translatable field="translatable" target-entity="' . Article::class . '"/>'));
        $driver = new XmlDriver(new DefaultFileLocator($this->dir, '.xml'));

        $translatable = $driver->loadMetadataForClass(new ReflectionClass(Article::class));
        $translation = $driver->loadMetadataForClass(new ReflectionClass(ArticleTranslation::class));

        $this->assertInstanceOf(TranslatableMetadata::class, $translatable);
        $this->assertSame(ArticleTranslation::class, $translatable->targetEntity);
        $this->assertSame('translations', $translatable->translations->name);
        $this->assertInstanceOf(TranslationMetadata::class, $translation);
        $this->assertSame(Article::class, $translation->targetEntity);
        $this->assertSame('locale', $translation->locale->name);
    }

    public function testXmlTranslationWithoutReferencedColumnNameUsesId(): void
    {
        $this->write(ArticleTranslation::class, 'xml', $this->xml('<hgabka:translatable field="translatable"/>'));
        $driver = new XmlDriver(new DefaultFileLocator($this->dir, '.xml'));

        $translation = $driver->loadMetadataForClass(new ReflectionClass(ArticleTranslation::class));

        // the (string) cast made the ?? 'id' default dead: the column name was ''
        $this->assertSame('id', $translation->referencedColumnName);
    }

    public function testXmlReferencedColumnNameIsRead(): void
    {
        $this->write(ArticleTranslation::class, 'xml', $this->xml('<hgabka:translatable referenced-column-name="uuid"/>'));
        $driver = new XmlDriver(new DefaultFileLocator($this->dir, '.xml'));

        $this->assertSame('uuid', $driver->loadMetadataForClass(new ReflectionClass(ArticleTranslation::class))->referencedColumnName);
    }

    public function testClassWithoutMappingFileHasNoMetadata(): void
    {
        $driver = new XmlDriver(new DefaultFileLocator($this->dir, '.xml'));

        $this->assertNull($driver->loadMetadataForClass(new ReflectionClass(Article::class)));
        $this->assertNull($driver->loadMetadataForClass(new ReflectionClass(Plain::class)));
    }

    public function testXmlDefinedTwiceIsAnError(): void
    {
        $this->write(Article::class, 'xml', $this->xml('<hgabka:translatable/><hgabka:translatable/>'));
        $driver = new XmlDriver(new DefaultFileLocator($this->dir, '.xml'));

        $this->expectExceptionMessage('Configuration defined twice');
        $driver->loadMetadataForClass(new ReflectionClass(Article::class));
    }

    public function testYamlMapping(): void
    {
        $this->write(Article::class, 'yml', Article::class . ":\n  hgabka:\n    translatable:\n      field: texts\n      currentLocale: current\n");
        $this->write(ArticleTranslation::class, 'yml', ArticleTranslation::class . ":\n  hgabka:\n    translatable: ~\n");
        $driver = new YamlDriver(new DefaultFileLocator($this->dir, '.yml'));

        $translatable = $driver->loadMetadataForClass(new ReflectionClass(Article::class));
        $translation = $driver->loadMetadataForClass(new ReflectionClass(ArticleTranslation::class));

        $this->assertSame('texts', $translatable->translations->name);
        $this->assertSame('current', $translatable->currentLocale->name);
        $this->assertSame(Article::class . 'Translation', $translatable->targetEntity);
        $this->assertSame(Article::class, $translation->targetEntity);
        $this->assertSame('id', $translation->referencedColumnName);
        $this->assertSame('locale', $translation->locale->name);
    }

    public function testYamlWithoutTheTranslatableKeyHasNoMetadata(): void
    {
        $this->write(Article::class, 'yml', Article::class . ":\n  other: 1\n");
        $driver = new YamlDriver(new DefaultFileLocator($this->dir, '.yml'));

        $this->assertNull($driver->loadMetadataForClass(new ReflectionClass(Article::class)));
    }

    private function write(string $class, string $extension, string $content): void
    {
        file_put_contents($this->dir . '/' . str_replace('\\', '.', $class) . '.' . $extension, $content);
    }

    private function xml(string $translatable): string
    {
        return '<?xml version="1.0"?><doctrine-mapping xmlns:hgabka="hgabka"><entity name="x">' . $translatable . '</entity></doctrine-mapping>';
    }
}
