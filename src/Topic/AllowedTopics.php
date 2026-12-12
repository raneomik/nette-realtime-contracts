<?php

declare(strict_types=1);

namespace Raneomik\NetteRealtimeContracts\Topic;

use Nette\Security\User;

/**
 * A TopicAuthorizer from a list: a topic is allowed when it equals a pattern, "*" standing for one path segment
 * ("room/*" allows "room/42", not "room/42/admin" nor "room"), "{user}" for the id of the logged-in user
 * ("player/{user}": their own topic only, nobody's when logged out). Anything else is denied; an empty list denies all.
 */
final readonly class AllowedTopics implements TopicAuthorizer
{
    private const string UserPlaceholder = '\{user\}'; // as preg_quote() leaves it

    /**
     * @var list<string>
     */
    private array $alternatives;

    /**
     * @param list<string> $patterns
     * @param ?User $user nette/security, needed by "{user}" only (autowired when the application has it)
     */
    public function __construct(
        array $patterns,
        private ?User $user = null,
    ) {
        // a segment never matches "*" nor "{...}": a Mercure selector like "room/{id}" or "*" would subscribe to every room
        $this->alternatives = array_map(
            static fn (string $pattern): string => str_replace('\*', '[^/*{}]+', preg_quote($pattern, '~')),
            $patterns,
        );
    }

    #[\Override]
    public function isAllowed(string $topic): bool
    {
        // the user is read on each call: one service answers every request of a worker, logged in or not
        $user = $this->user?->isLoggedIn() ? preg_quote((string) $this->user->getId(), '~') : '(?!)';
        $alternatives = str_replace(self::UserPlaceholder, $user, $this->alternatives);

        return [] !== $alternatives && 1 === preg_match('~^(?:' . implode('|', $alternatives) . ')$~D', $topic);
    }
}
