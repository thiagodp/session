<?php
declare(strict_types=1);

namespace phputil\session;

/**
 * Id generator.
 *
 * @author Thiago Delgado Pinto
 */
interface IdGenerator {

    const DEFAULT_ID_LENGTH = 32;
    const MINIMUM_ID_LENGTH = 16;


    /**
     * Returns a new, unique id.
     *
     * @return string
     */
    public function generate(): string;

}