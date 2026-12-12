<?php

declare(strict_types=1);

namespace Tests\Raneomik\NetteRealtimeContracts\Unit\Locale;

require \dirname(__DIR__, 2) . '/bootstrap.php';

use Raneomik\NetteRealtimeContracts\Locale\FixedLocaleSwitcher;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
final class FixedLocaleSwitcherTest extends TestCase
{
    public function testEnglishAloneByDefault(): void
    {
        $switcher = new FixedLocaleSwitcher();

        Assert::same(['en'], $switcher->locales());
        Assert::same('en', $switcher->current());
    }

    public function testInLocaleRestoresTheCurrentOneEvenOnError(): void
    {
        $switcher = new FixedLocaleSwitcher(['cs', 'fr'], 'fr');

        Assert::same('fr', $switcher->current());
        Assert::same('cs!', $switcher->inLocale('cs', static fn (): string => $switcher->current() . '!'));
        Assert::same('fr', $switcher->current());

        Assert::exception(static fn (): mixed => $switcher->inLocale('cs', static fn (): never => throw new \RuntimeException('boom')), \RuntimeException::class);
        Assert::same('fr', $switcher->current());
    }
}

(new FixedLocaleSwitcherTest())->run();
