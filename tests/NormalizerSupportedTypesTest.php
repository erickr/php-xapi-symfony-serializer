<?php

/*
 * This file is part of the xAPI package.
 *
 * (c) Christian Flothmann <christian.flothmann@xabbuh.de>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Xabbuh\XApi\Serializer\Symfony\Tests;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\PropertyNormalizer;
use Xabbuh\XApi\Model\Verb;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\AccountNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\ActorNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\AttachmentNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\ContextActivitiesNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\ContextNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\DefinitionNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\DocumentDataNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\ExtensionsNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\FilterNullValueNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\InteractionComponentNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\LanguageMapNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\ObjectNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\ResultNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\StatementNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\StatementResultNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\TimestampNormalizer;
use Xabbuh\XApi\Serializer\Symfony\Normalizer\VerbNormalizer;

/**
 * Verifies that getSupportedTypes() stays in sync with supportsNormalization()
 * and supportsDenormalization().
 *
 * Since Symfony 6.3 the Serializer only asks a normalizer's supports*() methods
 * about types listed in getSupportedTypes(). A class accepted by supports*() but
 * missing from getSupportedTypes() is silently handed to another normalizer.
 * Every type listed as cacheable must also get a stable supports*() answer.
 */
class NormalizerSupportedTypesTest extends TestCase
{
    private static $candidateClasses;

    public static function normalizerProvider(): array
    {
        return [
            'Account' => [new AccountNormalizer()],
            'Actor' => [new ActorNormalizer()],
            'Attachment' => [new AttachmentNormalizer()],
            'Context' => [new ContextNormalizer()],
            'ContextActivities' => [new ContextActivitiesNormalizer()],
            'Definition' => [new DefinitionNormalizer()],
            'DocumentData' => [new DocumentDataNormalizer()],
            'Extensions' => [new ExtensionsNormalizer()],
            'InteractionComponent' => [new InteractionComponentNormalizer()],
            'LanguageMap' => [new LanguageMapNormalizer()],
            'Object' => [new ObjectNormalizer()],
            'Result' => [new ResultNormalizer()],
            'Statement' => [new StatementNormalizer()],
            'StatementResult' => [new StatementResultNormalizer()],
            'Timestamp' => [new TimestampNormalizer()],
            'Verb' => [new VerbNormalizer()],
        ];
    }

    /**
     * @dataProvider normalizerProvider
     */
    public function testSupportedTypesAreNonEmptyAndCacheable($normalizer)
    {
        $supportedTypes = $normalizer->getSupportedTypes(null);

        $this->assertNotEmpty($supportedTypes);

        foreach ($supportedTypes as $type => $isCacheable) {
            $this->assertTrue($isCacheable, sprintf('%s should be cacheable for %s: supports*() only checks the class.', get_class($normalizer), $type));
        }

        $this->assertSame($supportedTypes, $normalizer->getSupportedTypes('json'));
    }

    /**
     * @dataProvider normalizerProvider
     */
    public function testEveryDenormalizableClassIsListed(DenormalizerInterface $normalizer)
    {
        $supportedTypes = $normalizer->getSupportedTypes('json');

        foreach (self::candidateClasses() as $class) {
            if ($normalizer->supportsDenormalization([], $class, 'json')) {
                $this->assertTrue(self::isCovered($class, $supportedTypes), sprintf('%s denormalizes to %s but getSupportedTypes() does not list it.', get_class($normalizer), $class));
            }
        }
    }

    /**
     * @dataProvider normalizerProvider
     */
    public function testEveryNormalizableClassIsListed(NormalizerInterface $normalizer)
    {
        $supportedTypes = $normalizer->getSupportedTypes('json');

        foreach (self::candidateClasses() as $class) {
            $reflection = new \ReflectionClass($class);

            if (!$reflection->isInstantiable()) {
                continue;
            }

            $object = $reflection->isInternal() ? new $class() : $reflection->newInstanceWithoutConstructor();

            if ($normalizer->supportsNormalization($object, 'json')) {
                $this->assertTrue(self::isCovered($class, $supportedTypes), sprintf('%s normalizes %s but getSupportedTypes() does not list it.', get_class($normalizer), $class));
            }
        }
    }

    /**
     * @dataProvider normalizerProvider
     */
    public function testEveryListedTypeIsHandled($normalizer)
    {
        foreach (array_keys($normalizer->getSupportedTypes('json')) as $type) {
            $this->assertTrue(self::isHandled($normalizer, $type), sprintf('%s lists %s in getSupportedTypes() but neither normalizes nor denormalizes it.', get_class($normalizer), $type));
        }
    }

    public function testFilterNullValueNormalizerDelegatesSupportedTypes()
    {
        $propertyNormalizer = new PropertyNormalizer();

        if (!method_exists($propertyNormalizer, 'getSupportedTypes')) {
            $this->markTestSkipped('getSupportedTypes() exists as of Symfony 6.3.');
        }

        $normalizer = new FilterNullValueNormalizer();

        $this->assertSame($propertyNormalizer->getSupportedTypes('json'), $normalizer->getSupportedTypes('json'));
        $this->assertSame($propertyNormalizer->getSupportedTypes(null), $normalizer->getSupportedTypes(null));
    }

    /**
     * Mirrors how Symfony's Serializer matches a class against getSupportedTypes().
     */
    private static function isCovered(string $class, array $supportedTypes): bool
    {
        foreach (array_keys($supportedTypes) as $type) {
            if ('*' === $type || 'object' === $type || $class === $type || is_subclass_of($class, $type)) {
                return true;
            }
        }

        return false;
    }

    private static function isHandled($normalizer, string $type): bool
    {
        if ($normalizer->supportsDenormalization([], $type, 'json')) {
            return true;
        }

        foreach (self::candidateClasses() as $class) {
            if ($class !== $type && !is_subclass_of($class, $type)) {
                continue;
            }

            if ($normalizer->supportsDenormalization([], $class, 'json')) {
                return true;
            }

            $reflection = new \ReflectionClass($class);

            if ($reflection->isInstantiable()) {
                $object = $reflection->isInternal() ? new $class() : $reflection->newInstanceWithoutConstructor();

                if ($normalizer->supportsNormalization($object, 'json')) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * All classes and interfaces of the php-xapi/model package plus the date classes.
     */
    private static function candidateClasses(): array
    {
        if (null !== self::$candidateClasses) {
            return self::$candidateClasses;
        }

        $classes = [\DateTime::class, \DateTimeImmutable::class, \DateTimeInterface::class];
        $modelDir = dirname((new \ReflectionClass(Verb::class))->getFileName());
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($modelDir, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ('php' !== $file->getExtension()) {
                continue;
            }

            $relativeName = substr($file->getPathname(), strlen($modelDir) + 1, -4);
            $class = 'Xabbuh\\XApi\\Model\\'.str_replace('/', '\\', $relativeName);

            if (class_exists($class) || interface_exists($class)) {
                $classes[] = $class;
            }
        }

        return self::$candidateClasses = $classes;
    }
}
