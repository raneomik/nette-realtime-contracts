<?php

declare(strict_types=1);

namespace Tests\Raneomik\NetteRealtimeContracts\Unit\Locale;

require \dirname(__DIR__, 2) . '/bootstrap.php';

use Contributte\Translation\FallbackResolver;
use Contributte\Translation\LocaleResolver;
use Contributte\Translation\Translator;
use Nette\DI\Container;
use Raneomik\NetteRealtimeContracts\Locale\ContributteLocaleSwitcher;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
final class ContributteLocaleSwitcherTest extends TestCase
{
    public function testLocalesOfTheTranslator(): void
    {
        $translator = $this->translator();
        Assert::same(['cs'], (new ContributteLocaleSwitcher($translator))->locales(), 'none declared: the current one');

        $translator->setLocalesWhitelist(['cs', 'fr']);
        Assert::same(['cs', 'fr'], (new ContributteLocaleSwitcher($translator))->locales());

        $translator->setLocalesWhitelist([
            'czech' => 'cs',
            'french' => 'fr',
        ]); // a NEON map keeps its keys
        Assert::same(['cs', 'fr'], (new ContributteLocaleSwitcher($translator))->locales(), 'a list, as LocaleSwitcher promises');
    }

    public function testInLocaleRestoresTheTranslatorLocaleEvenOnError(): void
    {
        $translator = $this->translator();
        $switcher = new ContributteLocaleSwitcher($translator);

        Assert::same('cs', $switcher->current());
        Assert::same('fr', $switcher->inLocale('fr', static fn (): string => $translator->getLocale()));
        Assert::same('cs', $translator->getLocale());

        Assert::exception(static fn (): mixed => $switcher->inLocale('fr', static fn (): never => throw new \RuntimeException('boom')), \RuntimeException::class);
        Assert::same('cs', $translator->getLocale());
    }

    private function translator(): Translator
    {
        return new Translator(new LocaleResolver(new Container()), new FallbackResolver(), 'cs');
    }
}

(new ContributteLocaleSwitcherTest())->run();
