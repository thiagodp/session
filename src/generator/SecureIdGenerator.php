<?php
declare(strict_types=1);

namespace phputil\session;

use Override;

/**
 * Cryptographically secure session id generator.
 *
 * @author Thiago Delgado Pinto
 */
class SecureIdGenerator implements IdGenerator {

    /**
     * Constructor
     *
     * @param int $idLength Desired id length. Optional.
     * @throws \InvalidArgumentException If the id length is below `IdGenerator::MINIMUM_ID_LENGTH`
     */
    public function __construct(
        public readonly int $idLength = IdGenerator::DEFAULT_ID_LENGTH
    ) {
        if ( $idLength < IdGenerator::MINIMUM_ID_LENGTH ) {
            throw new \InvalidArgumentException( 'Minimum id length is ' . IdGenerator::MINIMUM_ID_LENGTH );
        }
    }

    //
    // IdGenerator
    //

    #[Override]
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