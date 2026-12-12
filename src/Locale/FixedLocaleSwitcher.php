<?php

declare(strict_types=1);

namespace Raneomik\NetteRealtimeContracts\Locale;

/**
 * A LocaleSwitcher over a fixed list of locales, without a translator: an application in one language, or tests.
 */
final class FixedLocaleSwitcher implements LocaleSwitcher
{
    private string $current;

    /**
     * @param non-empty-list<string> $locales
     * @param ?string $current the first locale by default
     */
    public function __construct(
        private readonly array $locales = ['en'],
        ?string $current = null,
    ) {
        $this->current = $current ?? $locales[0];
    }

    #[\Override]
    public function locales(): array
    {
        return $this->locales;
    }

    #[\Override]
    public function current(): string
    {
        return $this->current;
    }

    #[\Override]
    public function inLocale(string $locale, \Closure $callback): mixed
    {
        $previous = $this->current;
        $this->current = $locale;

        try {
            return $callback();
        } finally {
            $this->current = $previous;
        }
    }
}
