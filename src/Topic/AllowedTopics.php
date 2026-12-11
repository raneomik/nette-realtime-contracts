<?php

declare(strict_types=1);

namespace Raneomik\NetteRealtimeContracts\Topic;

/**
 * A TopicAuthorizer from a list: a topic is allowed when it equals a pattern, "*" standing for one path segment
 * ("room/*" allows "room/42", not "room/42/admin" nor "room"). Anything else is denied; an empty list denies all.
 * For a rule on the user (their own "player/{id}"), implement TopicAuthorizer instead.
 */
final readonly class AllowedTopics implements TopicAuthorizer
{
    private string $regex;

    /**
     * @param list<string> $patterns
     */
    public function __construct(array $patterns)
    {
        // a segment never matches "*" nor "{...}": a Mercure selector like "room/{id}" or "*" would subscribe to every room
        $alternatives = array_map(
            static fn (string $pattern): string => str_replace('\*', '[^/*{}]+', preg_quote($pattern, '~')),
            $patterns,
        );
        $this->regex = [] === $alternatives ? '~(?!)~' : '~^(?:' . implode('|', $alternatives) . ')$~D';
    }

    #[\Override]
    public function isAllowed(string $topic): bool
    {
        return 1 === preg_match($this->regex, $topic);
    }
}
