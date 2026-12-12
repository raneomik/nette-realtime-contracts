# nette-realtime-contracts
[![.github/workflows/ci.yml](https://github.com/raneomik/nette-realtime-contracts/actions/workflows/ci.yml/badge.svg?style=flat-square)](https://github.com/raneomik/nette-realtime-contracts/actions/workflows/ci.yml)
[![.github/workflows/coverage.yml](https://github.com/raneomik/nette-realtime-contracts/actions/workflows/coverage.yml/badge.svg?style=flat-square)](https://github.com/raneomik/nette-realtime-contracts/actions/workflows/coverage.yml)
[![codecov](https://codecov.io/gh/raneomik/nette-realtime-contracts/graph/badge.svg?token=Bc23JJTFL0&style=flat-square)](https://codecov.io/gh/raneomik/nette-realtime-contracts)
[![Mutation Testing](https://github.com/raneomik/nette-realtime-contracts/actions/workflows/mutation-test.yml/badge.svg)](https://github.com/raneomik/nette-realtime-contracts/actions/workflows/mutation-test.yml)
[![Mutation testing badge](https://img.shields.io/endpoint?style=flat&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Franeomik%2Fnette-realtime-contracts%2Fmain)](https://dashboard.stryker-mutator.io/reports/github.com/raneomik/nette-realtime-contracts/main)

What [raneomik/nette-mercure](https://github.com/raneomik/nette-mercure) and
[raneomik/nette-pwa](https://github.com/raneomik/nette-pwa) share, so one application service answers both:

| | |
|---|---|
| `Topic\TopicAuthorizer` | `isAllowed(string $topic): bool`: may the visitor listen to this topic (Mercure subscription, Web Push subscription)? Yours to implement |
| `Topic\AllowedTopics` | a `TopicAuthorizer` from a list: `new AllowedTopics(['news', 'room/*'])`, `*` standing for one path segment, never matching a Mercure selector (`*`, `{id}`); everything else denied |
| `Locale\LocaleSwitcher` | the locales to publish in, the current one, `inLocale()` to render in another one. nette-mercure adapts contributte/translation by itself |
| `Locale\RequestedLocale::match()` | an untrusted locale (`<html lang>`) against the known ones: as is, `fr-FR` as `fr_FR`, then as `fr`; `null` when none matches |
| `Locale\PerLocale` | a value that depends on the locale it is delivered in (a link with the locale in its URL, a notification), resolved by the publisher once per locale |

```php
use Raneomik\NetteRealtimeContracts\Locale\PerLocale;
use Raneomik\NetteRealtimeContracts\Topic\TopicAuthorizer;

final class TopicAccess implements TopicAuthorizer
{
    public function __construct(private Nette\Security\User $user) {}

    public function isAllowed(string $topic): bool
    {
        return str_starts_with($topic, 'room/') || $topic === "player/{$this->user->getId()}";
    }
}

// each subscriber's locale gets its own link (nette-mercure, localized hub) or notification (nette-pwa)
$broadcaster->broadcast("player/$id", [
    'playUrl' => new PerLocale(fn (string $locale): string => $this->link('play!', ['locale' => $locale])),
], ['private' => true], 'played.stream.latte');

$pushSender->send("player/$id", new PerLocale(fn (string $locale): Notification => new Notification(
    $translator->translate('game.yourTurn', locale: $locale),
)));
```

Interfaces and small value objects only, no dependency: a change here is a change in every package using it.
