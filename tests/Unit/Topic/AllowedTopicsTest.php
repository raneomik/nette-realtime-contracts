<?php

declare(strict_types=1);

namespace Tests\Raneomik\NetteRealtimeContracts\Unit\Topic;

require \dirname(__DIR__, 2) . '/bootstrap.php';

use Nette\Security\IIdentity;
use Nette\Security\SimpleIdentity;
use Nette\Security\User;
use Nette\Security\UserStorage;
use Raneomik\NetteRealtimeContracts\Topic\AllowedTopics;
use Tester\Assert;
use Tester\TestCase;

/**
 * @testCase
 */
final class AllowedTopicsTest extends TestCase
{
    public function testExactTopic(): void
    {
        $topics = new AllowedTopics(['news', 'https://example.com/books/1']);

        Assert::true($topics->isAllowed('news'));
        Assert::true($topics->isAllowed('https://example.com/books/1'));
        Assert::false($topics->isAllowed('news/1'));
        Assert::false($topics->isAllowed('newsx'));
        Assert::false($topics->isAllowed("news\n"));
        Assert::false($topics->isAllowed('https://example.com/books/12'));
    }

    public function testWildcardIsOneSegment(): void
    {
        $topics = new AllowedTopics(['room/*', 'game/*/chat']);

        Assert::true($topics->isAllowed('room/42'));
        Assert::true($topics->isAllowed('game/7/chat'));
        Assert::false($topics->isAllowed('room'));
        Assert::false($topics->isAllowed('room/'));
        Assert::false($topics->isAllowed('room/42/admin'));
        Assert::false($topics->isAllowed('game/7/8/chat'));
    }

    public function testMercureSelectorsAreNeverMatchedByAWildcard(): void
    {
        $topics = new AllowedTopics(['room/*', '*']);

        Assert::false($topics->isAllowed('*'));
        Assert::false($topics->isAllowed('room/*'));
        Assert::false($topics->isAllowed('room/{id}'));
        Assert::true($topics->isAllowed('lobby'));
    }

    public function testRegexCharactersAreLiteral(): void
    {
        $topics = new AllowedTopics(['a.b', 'c~d']);

        Assert::true($topics->isAllowed('a.b'));
        Assert::false($topics->isAllowed('axb'));
        Assert::true($topics->isAllowed('c~d'));
    }

    public function testUserIsTheLoggedInUserOnly(): void
    {
        $user = new User(new class() implements UserStorage {
            private bool $in = false;

            private ?SimpleIdentity $identity = null;

            public function saveAuthentication(IIdentity $identity): void
            {
                $this->in = true;
                $this->identity = $identity instanceof SimpleIdentity ? $identity : null;
            }

            public function clearAuthentication(bool $clearIdentity): void
            {
                $this->in = false;
            }

            public function getState(): array
            {
                return [$this->in, $this->identity, null];
            }

            public function setExpiration(?string $expire, bool $clearIdentity): void
            {
            }
        });
        $topics = new AllowedTopics(['news', 'player/{user}/*'], $user);

        Assert::true($topics->isAllowed('news'));
        Assert::false($topics->isAllowed('player/7/inbox'), "logged out: nobody's");
        Assert::false($topics->isAllowed('player/{user}/inbox'), 'never the placeholder itself');

        $user->login(new SimpleIdentity(7));
        Assert::true($topics->isAllowed('player/7/inbox'), 'read on each call');
        Assert::false($topics->isAllowed('player/8/inbox'));
        Assert::false($topics->isAllowed('player/{user}/inbox'));

        $user->login(new SimpleIdentity('a.b'));
        Assert::true($topics->isAllowed('player/a.b/inbox'));
        Assert::false($topics->isAllowed('player/axb/inbox'), 'the id is literal');
    }

    public function testUserWithoutNetteSecurityIsNobody(): void
    {
        Assert::false((new AllowedTopics(['player/{user}']))->isAllowed('player/7'));
        Assert::false((new AllowedTopics(['player/{user}']))->isAllowed('player/{user}'));
    }

    public function testEmptyListDeniesAll(): void
    {
        Assert::false((new AllowedTopics([]))->isAllowed('news'));
        Assert::false((new AllowedTopics([]))->isAllowed(''));
    }
}

(new AllowedTopicsTest())->run();
