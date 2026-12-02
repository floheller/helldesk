<?php
/**
 * Wrapper für IRequest-Objekte, um die App gleichzeitig in Nextcloud und als standalone betreiben zu können.
 */
namespace OCP;


class IRequest {

    private array $requestVar;

    public function __construct(array $requestVar) {
        $this->requestVar=$requestVar;
    }

    public function getParams() {
        return $this->requestVar;
    }




}
