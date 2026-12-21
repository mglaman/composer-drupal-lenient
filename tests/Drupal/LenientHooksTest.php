<?php

declare(strict_types=1);

namespace ComposerDrupalLenient\Drupal;

use Drupal\Core\Extension\Extension;
use PHPUnit\Framework\TestCase;

/**
 * @coversDefaultClass \ComposerDrupalLenient\Drupal\LenientHooks
 */
final class LenientHooksTest extends TestCase
{
    private \ReflectionProperty $configProperty;

    protected function setUp(): void
    {
        $this->configProperty = new \ReflectionProperty(LenientHooks::class, 'config');
        $this->configProperty->setAccessible(true);
    }

    protected function tearDown(): void
    {
        // Reset the static cache between tests.
        $this->configProperty->setValue(null, null);
    }

    private function createExtension(string $name): Extension
    {
        $extension = $this->createMock(Extension::class);
        $extension->method('getName')->willReturn($name);
        return $extension;
    }

    /**
     * @covers ::systemInfoAlter
     */
    public function testAlreadyCompatibleSkipsProcessing(): void
    {
        $this->configProperty->setValue(null, ['allow-all' => true]);

        $info = ['core_incompatible' => false];
        $extension = $this->createExtension('views');

        (new LenientHooks())->systemInfoAlter($info, $extension, 'module');

        self::assertFalse($info['core_incompatible']);
    }

    /**
     * @covers ::systemInfoAlter
     * @covers ::getLenientConfig
     */
    public function testNoConfigDoesNothing(): void
    {
        $this->configProperty->setValue(null, false);

        $info = ['core_incompatible' => true];
        $extension = $this->createExtension('views');

        (new LenientHooks())->systemInfoAlter($info, $extension, 'module');

        self::assertTrue($info['core_incompatible']);
    }

    /**
     * @covers ::systemInfoAlter
     * @covers ::getLenientConfig
     */
    public function testAllowAllSetsCompatible(): void
    {
        $this->configProperty->setValue(null, ['allow-all' => true]);

        $info = ['core_incompatible' => true];
        $extension = $this->createExtension('views');

        (new LenientHooks())->systemInfoAlter($info, $extension, 'module');

        self::assertFalse($info['core_incompatible']);
    }

    /**
     * @covers ::systemInfoAlter
     * @covers ::getLenientConfig
     */
    public function testRuntimeCompatibilityFalseLeavesIncompatible(): void
    {
        $this->configProperty->setValue(null, [
            'allow-all' => true,
            'allowed-list' => ['drupal/views'],
            'runtime-compatibility' => false,
        ]);

        $info = ['core_incompatible' => true];
        $extension = $this->createExtension('views');

        (new LenientHooks())->systemInfoAlter($info, $extension, 'module');

        self::assertTrue($info['core_incompatible']);
    }

    /**
     * @covers ::systemInfoAlter
     * @covers ::getLenientConfig
     */
    public function testRuntimeCompatibilityTrueSetsCompatible(): void
    {
        $this->configProperty->setValue(null, [
            'allowed-list' => ['drupal/views'],
            'runtime-compatibility' => true,
        ]);

        $info = ['core_incompatible' => true];
        $extension = $this->createExtension('views');

        (new LenientHooks())->systemInfoAlter($info, $extension, 'module');

        self::assertFalse($info['core_incompatible']);
    }

    /**
     * @covers ::systemInfoAlter
     * @covers ::getLenientConfig
     */
    public function testAllowedListMatchSetsCompatible(): void
    {
        $this->configProperty->setValue(null, ['allowed-list' => ['drupal/views']]);

        $info = ['core_incompatible' => true];
        $extension = $this->createExtension('views');

        (new LenientHooks())->systemInfoAlter($info, $extension, 'module');

        self::assertFalse($info['core_incompatible']);
    }

    /**
     * @covers ::systemInfoAlter
     * @covers ::getLenientConfig
     */
    public function testAllowedListNoMatchLeavesIncompatible(): void
    {
        $this->configProperty->setValue(null, ['allowed-list' => ['drupal/token']]);

        $info = ['core_incompatible' => true];
        $extension = $this->createExtension('views');

        (new LenientHooks())->systemInfoAlter($info, $extension, 'module');

        self::assertTrue($info['core_incompatible']);
    }

    /**
     * @covers ::systemInfoAlter
     * @covers ::getLenientConfig
     */
    public function testNonArrayAllowedListDoesNothing(): void
    {
        $this->configProperty->setValue(null, ['allowed-list' => 'drupal/views']);

        $info = ['core_incompatible' => true];
        $extension = $this->createExtension('views');

        (new LenientHooks())->systemInfoAlter($info, $extension, 'module');

        self::assertTrue($info['core_incompatible']);
    }

    /**
     * @covers ::rootDirFromInstallPath
     */
    public function testRootDirFromInstallPathResolvesRelativeSegments(): void
    {
        $root = sys_get_temp_dir() . '/lenient-root-' . bin2hex(random_bytes(4));
        mkdir($root . '/vendor/composer', 0777, true);
        mkdir($root . '/vendor/mglaman/composer-drupal-lenient', 0777, true);

        try {
            self::assertSame(
                realpath($root),
                LenientHooks::rootDirFromInstallPath(
                    $root . '/vendor/composer/../mglaman/composer-drupal-lenient'
                )
            );
        } finally {
            rmdir($root . '/vendor/mglaman/composer-drupal-lenient');
            rmdir($root . '/vendor/mglaman');
            rmdir($root . '/vendor/composer');
            rmdir($root . '/vendor');
            rmdir($root);
        }
    }

    /**
     * @covers ::rootDirFromInstallPath
     */
    public function testRootDirFromInstallPathMissingPathReturnsNull(): void
    {
        self::assertNull(
            LenientHooks::rootDirFromInstallPath('/does/not/exist/vendor/mglaman/composer-drupal-lenient')
        );
    }
}
