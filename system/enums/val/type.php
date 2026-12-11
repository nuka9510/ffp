<?php
  namespace FFP\Enums\Val;

  enum Type: string {
    case STRING = 'string';
    case INT = 'int';
    case INTEGER = 'integer';
    case FLOAT = 'float';
    case DOUBLE = 'double';

    public function setType(mixed $var): mixed {
      if ($this->____chkType($var)) {
        return match ($this) {
          Type::FLOAT,
          Type::DOUBLE => floatval($var),
          default => $var,
        };
      }

      if (
        is_string($var) &&
        $this->____chkStrType($var)
      ) {
        return match ($this) {
          Type::STRING => $var,
          Type::INT,
          Type::INTEGER => intval($var),
          Type::FLOAT,
          Type::DOUBLE => floatval($var),
        };
      } else { return null; }
    }

    private function ____chkType(mixed $var): bool {
      return match ($this) {
        Type::STRING => is_string($var),
        Type::INT,
        Type::INTEGER => is_int($var),
        Type::FLOAT,
        Type::DOUBLE => is_int($var) ||
                        is_float($var),
      };
    }

    private function ____chkStrType(string $var): bool {
      return match ($this) {
        Type::STRING => true,
        Type::INT,
        Type::INTEGER => is_numeric($var) &&
                        $var == intval($var),
        Type::FLOAT,
        Type::DOUBLE => is_numeric($var) &&
                        $var == floatval($var),
      };
    }
  }
?>