<?php

declare(strict_types=1);

namespace Tests\Raneomik\NetteRealtimeContracts\Unit\Locale;

require \dirname(__DIR__, 2) . '/bootstrap.php';

use Raneomik\NetteRealtimeContracts\Locale\RequestedLocale;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
final class RequestedLocaleTest extends TestCase
{
    private const array Known = ['cs', 'fr', 'pt-BR', 'zh_TW'];

    public function testAsIsFirst(): void
    {
        Assert::same('pt-BR', RequestedLocale::match('pt-BR', self::Known));
        Assert::same('cs', RequestedLocale::match('cs', self::Known));
    }

    public function testRegionalTagWithAnUnderscore(): void
    {
        Assert::same('zh_TW', RequestedLocale::match('zh-TW', self::Known));
    }

    public function testTheLanguageOfARegionalTag(): void
    {
        Assert::same('fr', RequestedLocale::match('fr-FR', self::Known));
        Assert::same('fr', RequestedLocale::match('fr_CA', self::Known));
        Assert::same('fr', RequestedLocale::match('FR', self::Known));
    }

    public function testNoMatch(): void
    {
        Assert::null(RequestedLocale::match('de', self::Known));
        Assert::null(RequestedLocale::match('', self::Known));
        Assert::null(RequestedLocale::match(null, self::Known));
        Assert::null(RequestedLocale::match('fr', []));
    }
}

(new RequestedLocaleTest())->run();
