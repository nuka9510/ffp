<?php
  namespace FFP\Database;

  class MySqlDriver extends \FFP\Implements\Database\Driver {
    private string $_version;

    private bool $_sLock;

    /**
     * @var array{
     *   'NOWAIT': boolean,
     *   'SKIP LOCKED': boolean
     * }
     */
    private array $_lockOption;

    public function __construct(\FFP\DTO\Database\Driver $config) {
      parent::__construct($config);

      try {
        $this->connect();
      } catch (\Throwable $th) { throw $th; }

      $this->____setVersion();
      $this->____setSLock();
    }

    /**
     * @param null|\FFP\Enums\Database\Mysql\Option $option
     * @throws \PDOException|\FFP\Errors\Database\Driver
     */
    public function select(?\FFP\Interfaces\Database\SelectOption $option = null): void {
      try {
        if ($this->inTransaction()) {
          match ($this->_transactionMode) {
            \FFP\Enums\Database\Transaction::R => array_push($this->_sql, ($this->_sLock) ? 'FOR SHARE' : 'LOCK IN SHARE MODE'),
            \FFP\Enums\Database\Transaction::W => array_push($this->_sql, 'FOR UPDATE'),
          };

          if (
            isset($option) &&
            $this->_lockOption[$option->value]
          ) {
            match ($option) {
              \FFP\Enums\Database\Mysql\Option::NOWAIT,
              \FFP\Enums\Database\Mysql\Option::SKIP_LOCKED => array_push($this->_sql, $option->value),
            };
          }
        }

        $this->____execute();
      } catch (\Throwable $th) { throw $th; }
    }

    private function ____setVersion(): void {
      $version = $this->_pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);

      $this->_dbms = preg_match('/MariaDB/', $version) ? 'mariaDB' : 'mysql';

      $pattern = ($this->dbms === 'mariaDB')
        ? '/^(?:5\.5\.5-(?=\d))?(\d+\.\d+\.\d+)/'
        : '/^(\d+\.\d+\.\d+)/';

      $this->_version = preg_match($pattern, $version, $matches) ? $matches[1] : '0.0.0';
    }

    private function ____setSLock(): void {
      switch ($this->dbms) {
        case 'mysql':
          $this->_sLock = version_compare($this->_version, '8.0.1', '>=');
          $this->_lockOption = array(
            'NOWAIT' => $this->sLock,
            'SKIP LOCKED' => $this->sLock
          );

          break;
        case 'mariaDB':
          $this->_sLock = false;
          $this->_lockOption = array(
            'NOWAIT' => version_compare($this->_version, '10.3.0', '>='),
            'SKIP LOCKED' => version_compare($this->_version, '10.6.0', '>=')
          );

          break;
      }
    }
  }
?>