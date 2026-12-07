<?php
  use \FFP\Route\Http;

  Http\ROUTER->get('/', [\Controllers\Index::class, 'getIndex']);

  Http\ROUTER->get('/{id:number}', [\Controllers\Index::class, 'getIndex']);
?>