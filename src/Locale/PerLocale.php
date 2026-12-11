<?php

declare(strict_types=1);

namespace Raneomik\NetteRealtimeContracts\Locale;

/**
 * A value that depends on the locale it is delivered in (a link with the locale in its URL, a formatted date, a push
 * notification...), when the data is built once, by the publisher, and delivered once per locale.
 * The publisher resolves it per locale: in() for a single value, resolve() for the values of a data array.
 */
final readonly class PerLocale
{
    /**
     * @param \Closure(string): mixed $value called with the locale, once per delivery
     */
    public function __construct(
        private \Closure $value,
    ) {
    }

    public function in(string $locale): mixed
    {
        return ($this->value)($locale);
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed> $data with every PerLocale, at any depth of arrays, replaced by its value in $locale
     */
    public static function resolve(array $data, string $locale): array
    {
        return array_map(static fn (mixed $value): mixed => match (true) {
            $value instanceof self => $value->in($locale),
            \is_array($value) => self::resolve($value, $locale),
            default => $value,
        }, $data);
    }
}
