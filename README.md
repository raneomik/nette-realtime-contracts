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
| `Topic\AllowedTopics` | a `TopicAuthorizer` from a list: `new AllowedTopics(['news', 'room/*', 'player/{user}'], $user)`, `*` standing for one path segment, never matching a Mercure selector (`*`, `{id}`), `{user}` for the id of the logged-in `Nette\Security\User` (nobody when logged out); everything else denied. nette-mercure's `topics` and nette-pwa's `push: topics` options create it |
| `Locale\LocaleSwitcher` | the locales to publish in, the current one, `inLocale()` to render in another one. Yours to implement, unless one below fits |
| `Locale\ContributteLocaleSwitcher` | a `LocaleSwitcher` over contributte/translation: nette-mercure and nette-pwa use it when the application has its Translator and no `LocaleSwitcher` service |
| `Locale\FixedLocaleSwitcher` | a `LocaleSwitcher` over a fixed list, without translator: `new FixedLocaleSwitcher(['cs', 'en'])`. An application in one language, or tests |
| `Locale\RequestedLocale::match()` | an untrusted locale (`<html lang>`) against the known ones: as is, `fr-FR` as `fr_FR`, then as `fr`; `null` when none matches |
| `Locale\PerLocale` | a value that depends on the locale it is delivered in (a link with the locale in its URL, a notification), resolved by the publisher once per locale, inside `LocaleSwitcher::inLocale()`: the translator speaks that locale |

```php
use Raneomik\NetteRealtimeContracts\Locale\PerLocale;
use Raneomik\NetteRealtimeContracts\Topic\TopicAuthorizer;

// a list is enough most of the time: `topics: [news, 'room/*', 'player/{user}']` (nette-mercure or nette-pwa);
// a rule of your own otherwise
final class TopicAccess implements TopicAuthorizer
{
    public function __construct(private Rooms $rooms) {}

    public function isAllowed(string $topic): bool
    {
        return str_starts_with($topic, 'room/') && $this->rooms->exists(substr($topic, 5));
    }
}

// each subscriber's locale gets its own link (nette-mercure, localized hub) or notification (nette-pwa)
$broadcaster->broadcast("player/$id", [
    'playUrl' => new PerLocale(fn (string $locale): string => $this->link('play!', ['locale' => $locale])),
], ['private' => true], 'played.stream.latte');

$pushSender->send("player/$id", new PerLocale(fn (): Notification => new Notification(
    $translator->translate('game.yourTurn'), // already in the listener's locale
)));
```

Interfaces and small value objects only, no required dependency (contributte/translation and nette/security are used only
when the application has them): a change here is a change in every package using it.
