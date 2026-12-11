<?php
  namespace FFP\Interfaces\Route;

  /**
   * @property-read \FFP\App $context
   * @property-read \Psr\Http\Message\ServerRequestInterface $request
   */
  interface Request extends \Psr\Http\Message\ServerRequestInterface {
    public function __construct(\FFP\App $app);

    public function getParams(): array;

    public function getReferer(): ?string;

    public function getClientIp(): ?string;
  }
?>