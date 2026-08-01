<?php
declare(strict_types=1);

namespace phputil\session;

use \Override;

/**
 * Fake id transporter, useful for testing purposes.
 *
 * @author Thiago Delgado Pinto
 */
class FakeIdTransporter implements IdTransporter {

    public function __construct(
        public string|null $sessionId = null,
        public bool $needsPublishingOnEveryUpdate = false
    ) {
    }

    //
    // IdTransporter
    //

    #[Override]
    public function needsPublishingOnEverySessionDataUpdate(): bool {
        return $this->needsPublishingOnEveryUpdate;
    }

    #[Override]
    public function get(): string|null {
        return $this->sessionId;
    }

    #[Override]
    public function publish( string $sessionId, ?int $expiration = null, array $options = [] ): void {
        $this->sessionId = $sessionId;
    }

    #[Override]
    public function invalidate( string $sessionId, array $options = [] ): void {
        $this->sessionId = null;
    }

}