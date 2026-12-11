<?php

declare(strict_types=1);

namespace Raneomik\NetteRealtimeContracts\Topic;

/**
 * May the current visitor listen to this topic? Asked for each topic a page asks for: Mercure subscription,
 * Web Push subscription. One application service usually answers for both.
 */
interface TopicAuthorizer
{
    public function isAllowed(string $topic): bool;
}
