<?php

declare(strict_types=1);

namespace Raneomik\NetteRealtimeContracts\Locale;

/**
 * The locale a page asks for, often untrusted (its <html lang>), matched against the locales the application knows.
 */
final class RequestedLocale
{
    /**
     * "fr-FR" is tried as is, as "fr_FR", then as its language "fr".
     *
     * @param array<string> $known
     *
     * @return null|string the known locale, null when none matches: the caller falls back to its current one
     */
    public static function match(?string $requested, array $known): ?string
    {
        if (null === $requested) {
            return null;
        }

        foreach ([$requested, strtr($requested, '-', '_'), strtolower((string) strtok($requested, '-_'))] as $candidate) {
            if (\in_array($candidate, $known, true)) {
                return $candidate;
            }
        }

        return null;
    }
}
