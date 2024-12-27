<?php
namespace phputil\session;

class SessionContent {

    /**
     * Creates a session content.
     *
     * @param string $id Session id.
     * @param array<string, mixed> $content Content.
     * @param int $creation Creation time in Unix format.
     * @param int $update Update time in Unix format.
     */
    public function __construct(
        public string $id,
        public array $content = [],
        public int $creation = 0,
        public int $update = 0
    ) {
    }

    public function setItem( string $key, mixed $value ): SessionContent {
        $this->content[ $key ] = $value;
        return $this;
    }

    public function getItem( string $key ): mixed {
        return $this->content[ $key ] ?? null;
    }

    public function hasItem( string $key ): bool {
        return array_key_exists( $key, $this->content );
    }

    public function setUpdate( int $value ): SessionContent {
        $this->update = $value;
        return $this;
    }
}