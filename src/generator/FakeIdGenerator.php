<?php
declare(strict_types=1);

namespace phputil\session;

use Override;

/**
 * Fake id generator, useful for testing purposes.
 *
 * @author Thiago Delgado Pinto
 */
class FakeIdGenerator implements IdGenerator {

    public function __construct( public string $id ) {}

    //
    // IdGenerator
    //

    #[Override]
    public function generate(): string {
        return $this->id;
    }
}