<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Cryptographically secure session id generator.
 *
 * @author Thiago Delgado Pinto
 */
class SecureSessionIdGenerator implements SessionIdGenerator {

    public function __construct(
        public readonly int $idLength = SessionIdGenerator::DEFAULT_ID_LENGTH
    ) {
        if ( $idLength < SessionIdGenerator::MINIMUM_ID_LENGTH ) {
            throw new \InvalidArgumentException( 'Minimum id length is ' . SessionIdGenerator::MINIMUM_ID_LENGTH );
        }
    }

    public function generate(): string {

        /** @var int<1,max> */
        $bytes = (int) \round( $this->idLength / 2, 0, PHP_ROUND_HALF_UP ); // e.g. 17 -> 8.5 -> 9 bytes == 18 chars

        $result = \bin2hex( \random_bytes( $bytes ) ); // e.g. 64 hex chars == 256 bits
        if ( \strlen( $result ) > $this->idLength ) {
            $result = \substr( $result, 0, $this->idLength );
        }
        return $result;
    }
}