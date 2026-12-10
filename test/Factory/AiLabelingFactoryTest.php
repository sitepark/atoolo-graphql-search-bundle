<?php

declare(strict_types=1);

namespace Atoolo\GraphQL\Search\Test\Factory;

use Atoolo\GraphQL\Search\Dto\AiLabelingReference;
use Atoolo\GraphQL\Search\Factory\AiLabelingFactory;
use Atoolo\GraphQL\Search\Types\AiLabeling;
use Atoolo\Resource\Loader\ConfigLoader;
use Atoolo\Resource\ResourceLanguage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;

#[CoversClass(AiLabelingFactory::class)]
class AiLabelingFactoryTest extends TestCase
{
    private const URL = '/ai-content-labeling/image/generated.php';

    private const REFERENCE = [
        'key' => 'trainedAlgorithmicMedia',
        'config' => self::URL,
    ];

    private ConfigLoader&Stub $configLoader;

    private AiLabelingFactory $factory;

    public function setUp(): void
    {
        $this->configLoader = $this->createStub(ConfigLoader::class);
        $this->factory = new AiLabelingFactory($this->configLoader);
    }

    public function testCreateWithRichText(): void
    {
        $this->givenConfig([
            'key' => 'trainedAlgorithmicMedia',
            'title' => 'KI-generiert',
            'text' => [
                'modelType' => 'html.richText',
                'text' => '<p>Mit KI erzeugt.</p>',
            ],
        ]);

        $this->assertEquals(
            new AiLabeling('trainedAlgorithmicMedia', 'KI-generiert', '<p>Mit KI erzeugt.</p>'),
            $this->factory->create(self::reference(self::REFERENCE)),
        );
    }

    public function testCreateWithStringText(): void
    {
        $this->givenConfig(['title' => 'KI-generiert', 'text' => '<p>Mit KI erzeugt.</p>']);

        $this->assertEquals(
            new AiLabeling('trainedAlgorithmicMedia', 'KI-generiert', '<p>Mit KI erzeugt.</p>'),
            $this->factory->create(self::reference(self::REFERENCE)),
        );
    }

    public function testLoadsConfigInLanguageOfResource(): void
    {
        $lang = ResourceLanguage::of('en');
        $configLoader = $this->createMock(ConfigLoader::class);
        $configLoader->expects($this->once())
            ->method('load')
            ->with(self::URL, $lang)
            ->willReturn(['title' => 'AI generated', 'text' => '<p>With AI.</p>']);

        $labeling = (new AiLabelingFactory($configLoader))->create(
            new AiLabelingReference(self::REFERENCE, $lang),
        );

        $this->assertEquals('AI generated', $labeling?->title);
    }

    public function testKeyOfConfigAsFallback(): void
    {
        $this->givenConfig(['key' => 'fromConfig', 'title' => 'T', 'text' => 'Text']);

        $labeling = $this->factory->create(self::reference(['config' => self::URL]));

        $this->assertEquals('fromConfig', $labeling?->key);
    }

    public function testKeyOfReferenceWins(): void
    {
        $this->givenConfig(['key' => 'fromConfig', 'title' => 'T', 'text' => 'Text']);

        $labeling = $this->factory->create(self::reference(self::REFERENCE));

        $this->assertEquals('trainedAlgorithmicMedia', $labeling?->key);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function emptyKeys(): array
    {
        return [
            'empty string' => [''],
            'null' => [null],
            'not a string' => [42],
        ];
    }

    #[DataProvider('emptyKeys')]
    public function testKeyOfConfigAsFallbackForEmptyKey(mixed $key): void
    {
        $this->givenConfig(['key' => 'fromConfig', 'title' => 'T', 'text' => 'Text']);

        $labeling = $this->factory->create(
            self::reference(['key' => $key, 'config' => self::URL]),
        );

        $this->assertEquals('fromConfig', $labeling?->key);
    }

    /**
     * @return array<string, array{array<array-key, mixed>}>
     */
    public static function invalidReferences(): array
    {
        return [
            'empty' => [[]],
            'without config' => [['key' => 'trainedAlgorithmicMedia']],
            'empty config' => [['key' => 'trainedAlgorithmicMedia', 'config' => '']],
            'config not a string' => [['key' => 'trainedAlgorithmicMedia', 'config' => ['x']]],
        ];
    }

    /**
     * @param array<array-key, mixed> $reference
     */
    #[DataProvider('invalidReferences')]
    public function testInvalidReference(array $reference): void
    {
        $this->givenConfig(['title' => 'T', 'text' => 'Text']);

        $this->assertNull($this->factory->create(self::reference($reference)));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pathsOutsideOfLabelingConfigs(): array
    {
        return [
            'other config' => ['/manifest.php'],
            'without leading slash' => ['ai-content-labeling/image/x.php'],
            'prefix without slash' => ['/ai-content-labeling.php'],
            'similar prefix' => ['/ai-content-labeling-other/x.php'],
            'not php' => ['/ai-content-labeling/image/x.json'],
            'php in the middle' => ['/ai-content-labeling/image/x.php.bak'],
            'parent dir' => ['/ai-content-labeling/../index.php'],
            'parent dir nested' => ['/ai-content-labeling/image/../../index.php'],
        ];
    }

    #[DataProvider('pathsOutsideOfLabelingConfigs')]
    public function testRejectsPathOutsideOfLabelingConfigs(string $path): void
    {
        $configLoader = $this->createMock(ConfigLoader::class);
        $configLoader->expects($this->never())->method('load');

        $labeling = (new AiLabelingFactory($configLoader))->create(
            self::reference(['key' => 'k', 'config' => $path]),
        );

        $this->assertNull($labeling);
    }

    public function testMissingConfig(): void
    {
        $this->configLoader->method('load')->willReturn(null);

        $this->assertNull($this->factory->create(self::reference(self::REFERENCE)));
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function configsWithoutNotice(): array
    {
        return [
            'no key' => [['title' => 'T', 'text' => 'Text']],
            'no title' => [['key' => 'k', 'text' => 'Text']],
            'empty title' => [['key' => 'k', 'title' => '', 'text' => 'Text']],
            'whitespace title' => [['key' => 'k', 'title' => " \t", 'text' => 'Text']],
            'no text' => [['key' => 'k', 'title' => 'T']],
            'empty text' => [['key' => 'k', 'title' => 'T', 'text' => '']],
            'whitespace text' => [['key' => 'k', 'title' => 'T', 'text' => " \n "]],
            'empty paragraph' => [['key' => 'k', 'title' => 'T', 'text' => '<p></p>']],
            'nbsp only' => [['key' => 'k', 'title' => 'T', 'text' => "<p>&nbsp;\u{00A0}</p>"]],
            'empty rich text' => [['key' => 'k', 'title' => 'T', 'text' => [
                'modelType' => 'html.richText',
                'text' => '<p> </p>',
            ]]],
            'rich text without text' => [['key' => 'k', 'title' => 'T', 'text' => [
                'modelType' => 'html.richText',
            ]]],
            'text not a string' => [['key' => 'k', 'title' => 'T', 'text' => 42]],
        ];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('configsWithoutNotice')]
    public function testConfigWithoutNotice(array $config): void
    {
        $this->givenConfig($config);

        $this->assertNull(
            $this->factory->create(self::reference(['config' => self::URL])),
        );
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private static function reference(array $data): AiLabelingReference
    {
        return new AiLabelingReference($data, ResourceLanguage::default());
    }

    /**
     * @param array<string, mixed> $config
     */
    private function givenConfig(array $config): void
    {
        $this->configLoader->method('load')->willReturn($config);
    }
}
