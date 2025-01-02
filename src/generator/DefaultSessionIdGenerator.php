<?php
namespace phputil\session;

/**
 * Generates a Session Id using PHP's native functions.
 *
 * @author Thiago Delgado Pinto
 */
class DefaultSessionIdGenerator implements SessionIdGenerator {

    private int $lengthInCharacters;
    private int $sizeInBytes;

    public function __construct(
        int $lengthInCharacters = 20
    ) {
        $this->lengthInCharacters = $lengthInCharacters;
        if ( $this->lengthInCharacters < 1 ) {
            $this->lengthInCharacters = 1;
        }
        $this->sizeInBytes = (int) round( $this->lengthInCharacters / 2 );
    }

    /** @inheritDoc */
    public function generate(): string {
        $content = bin2hex( random_bytes( $this->sizeInBytes ) );
        $length = strlen( $content );
        if ( $length > $this->lengthInCharacters ) {
            return substr( $content, 0, $this->lengthInCharacters );
        }
        return $content;
    }

}
