<?php
  namespace Controllers;

  class Index extends \FFP\Core\Controller {
    public function getIndex(int $id = 0): \Psr\Http\Message\ResponseInterface { return $this->response->view('index', array('id' => $id)); }
  }
?>