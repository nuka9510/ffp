# Database CRUD 가이드

FFP 프레임워크의 `\FFP\Core\Model`을 이용한 CRUD 및 트랜잭션 작업 방법입니다.

## 1. 기본 CRUD

```php
<?php
  use \FFP\Enums\Database\Operator;

  // SELECT (단건 / 다건)
  $this->query('SELECT * FROM users');
  $this->where(Operator::AND, 'status = ?', array('active'));
  $this->select();
  $row = $this->fetch();      // 단건 조회
  $rows = $this->fetchAll();  // 전체 조회

  // INSERT
  $this->query('INSERT INTO users (name) VALUES (?)', array('val'));
  $this->insert();
  $insertId = $this->lastInsertId();

  // UPDATE
  $this->query('UPDATE users');
  $this->set('name = ?', array('new'));
  $this->where(Operator::AND, 'id = ?', array(1));
  $this->update();

  // DELETE
  $this->query('DELETE FROM users');
  $this->where(Operator::AND, 'id = ?', array(1));
  $this->delete();
?>
```

## 2. 트랜잭션

`beginTransaction()`에는 읽기(`Transaction::R`) 또는 쓰기(`Transaction::W`) 모드를 전달하며, 각 DBMS 드라이버에 맞는 잠금 전략이 적용됩니다.

```php
<?php
  use \FFP\Enums\Database\Operator;
  use \FFP\Enums\Database\Transaction;

  try {
    $this->beginTransaction(Transaction::W);

    $this->query('UPDATE accounts');
    $this->set('balance = balance - ?', array(1000));
    $this->where(Operator::AND, 'id = ?', array(1));
    $this->update();

    $this->commit();
  } catch (\Throwable $th) {
    if ($this->inTransaction()) { $this->rollback(); }

    throw $th;
  }
?>
```

---

- **[Database 드라이버 지원 현황](./database_drivers.md)**
- **[API 레퍼런스 — Model](./api_reference.md#6-ffpcoremodel)**
