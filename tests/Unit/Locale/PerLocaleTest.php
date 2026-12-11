<?php

declare(strict_types=1);

namespace Tests\Raneomik\NetteRealtimeContracts\Unit\Locale;

require \dirname(__DIR__, 2) . '/bootstrap.php';

use Raneomik\NetteRealtimeContracts\Locale\PerLocale;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
final class PerLocaleTest extends TestCase
{
    public function testInCallsTheValueWithTheLocale(): void
    {
        Assert::same('/cs/play', (new PerLocale(static fn (string $locale): string => "/{$locale}/play"))->in('cs'));
    }

    public function testResolveReplacesEveryPerLocaleAtAnyDepth(): void
    {
        $link = new PerLocale(static fn (string $locale): string => "/{$locale}/play");

        Assert::same([
            'play' => '/fr/play',
            'cells' => [
                3 => '/fr/play',
                'deep' => ['/fr/play'],
            ],
            'plain' => 'kept',
            'count' => 2,
        ], PerLocale::resolve([
            'play' => $link,
            'cells' => [
                3 => $link,
                'deep' => [$link],
            ],
            'plain' => 'kept',
            'count' => 2,
        ], 'fr'));
    }
}

(new PerLocaleTest())->run();
